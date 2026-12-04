<?php

namespace App\Outbox;

use App\Models\AccessRecord;
use App\Outbox\Contracts\AccessLogClient;
use App\Outbox\DTO\OutboxSummary;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendAccessLogsService
{
    public function __construct(private AccessLogClient $client) {}

    public function send(): OutboxSummary
    {
        $batchSize = (int) config('central.outbox_batch_size', 500);
        $afterId = 0;
        $batches = $sent = $accepted = $rejected = 0;

        while (true) {
            // Cursor por id: só pendentes, sempre avançando. Garante que um lote
            // 100% rejeitado não seja re-buscado (evita loop) — os rejeitados
            // seguem null e voltam no próximo ciclo diário (auto-cura).
            $records = AccessRecord::whereNull('sent_to_central_at')
                ->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit($batchSize)
                ->get();

            if ($records->isEmpty()) {
                break;
            }

            $afterId = (int) $records->last()->id;
            $batchIds = $records->pluck('id')->all();
            $rows = $records->map(fn (AccessRecord $r) => $this->toPayload($r))->all();

            try {
                $ack = $this->client->send($rows);
            } catch (Throwable $e) {
                // Falha de request inteiro (401/422/rede): nada marcado, re-tenta
                // tudo no ciclo seguinte (amanhã).
                Log::error('Falha no envio de logs de acesso ao servidor central', [
                    'batch' => $batches + 1,
                    'count' => count($rows),
                    'exception' => $e->getMessage(),
                ]);
                break;
            }

            $batches++;
            $sent += count($rows);

            $toMark = array_values(array_intersect($ack->accepted, $batchIds));
            if ($toMark !== []) {
                AccessRecord::whereIn('id', $toMark)->update(['sent_to_central_at' => now()]);
                $accepted += count($toMark);
            }

            foreach ($ack->rejected as $item) {
                $rejected++;
                Log::warning('Registro de acesso rejeitado pelo servidor central', [
                    'source_id' => $item['source_id'] ?? null,
                    'reason' => $item['reason'] ?? null,
                ]);
            }
        }

        $summary = new OutboxSummary(batches: $batches, sent: $sent, accepted: $accepted, rejected: $rejected);

        Log::info('Envio de logs de acesso ao servidor central concluído', [
            'batches' => $summary->batches,
            'sent' => $summary->sent,
            'accepted' => $summary->accepted,
            'rejected' => $summary->rejected,
        ]);

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    private function toPayload(AccessRecord $record): array
    {
        return [
            'id' => $record->id,                          // chave de idempotência → source_id
            'tag_code' => $record->tag_code,
            'portaria_external_id' => $record->portaria_external_id,
            'tag_binding_external_id' => $record->tag_binding_external_id,
            'tag_group_link_external_id' => $record->tag_group_link_external_id,
            'decision' => $record->decision->value,       // enum → 'allowed'|'denied'
            'deny_reason' => $record->deny_reason,
            'type' => $record->type->value,               // enum → 'tag'|'manual'
            'operator' => $record->operator,
            'decided_at' => $record->decided_at?->toIso8601String(),
            'created_at' => $record->created_at?->toIso8601String(),
            'updated_at' => $record->updated_at?->toIso8601String(),
        ];
    }
}
