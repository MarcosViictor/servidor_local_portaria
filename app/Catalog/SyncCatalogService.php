<?php

namespace App\Catalog;

use App\Catalog\Contracts\CatalogClient;
use App\Catalog\DTO\CatalogSnapshot;
use App\Enums\SyncStatus;
use App\Models\AccessGroup;
use App\Models\GateEvent;
use App\Models\GroupGateLink;
use App\Models\GroupSchedule;
use App\Models\Portaria;
use App\Models\Staff;
use App\Models\SyncRun;
use App\Models\TagGroupLink;
use App\Models\Vehicle;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SyncCatalogService
{
    public function __construct(private CatalogClient $client) {}

    /** Tabelas espelho por chave de counts ⇒ [model, propriedade do snapshot]. */
    private const MIRRORS = [
        'gates' => [Portaria::class, 'gates'],
        'groups' => [AccessGroup::class, 'groups'],
        'vehicles' => [Vehicle::class, 'vehicles'],
        'staff' => [Staff::class, 'staff'],
        'group_gate_links' => [GroupGateLink::class, 'groupGateLinks'],
        'tag_group_links' => [TagGroupLink::class, 'tagGroupLinks'],
        'schedules' => [GroupSchedule::class, 'schedules'],
        'events' => [GateEvent::class, 'events'],
    ];

    /**
     * @param  bool  $full  ignora o marcador incremental e remove do espelho o que não veio do servidor central
     *                      (só quando pedido explicitamente; carga completa automática nunca poda)
     * @param  (Closure(array<string, int>): bool)|null  $confirmPrune  recebe o que seria removido; false ⇒ não remove
     */
    public function sync(bool $full = false, ?Closure $confirmPrune = null): SyncRun
    {
        $since = $full ? null : $this->lastSyncedThrough();

        $run = SyncRun::create([
            'status' => SyncStatus::Running,
            'started_at' => now(),
            'updated_since' => $since,
        ]);

        try {
            $snapshot = $this->client->fetchCatalog($since);

            $prune = $full ? $this->pendingPrune($snapshot) : [];

            $refused = $prune !== [] && $confirmPrune !== null && ! $confirmPrune($prune);
            if ($refused) {
                $prune = [];
            }

            $counts = DB::transaction(function () use ($snapshot, $prune, $full, $refused) {
                $counts = $this->persist($snapshot);

                foreach ($prune as $key => $_) {
                    $this->absent($key, $snapshot)->delete();
                }

                // Evento ausente com o relé desativado por ele: não apaga, marca removido — o
                // EventAutomationService religa o relé e encerra o desligamento na próxima rodada.
                if ($full && ! $refused) {
                    $this->inProgressEvents(GateEvent::whereNotIn('external_id', array_column($snapshot->events, 'external_id')))
                        ->update(['removed' => true]);
                }

                return $full ? $counts + ['pruned' => $prune] : $counts;
            });

            $run->update([
                'status' => SyncStatus::Success,
                'finished_at' => now(),
                'synced_through' => $snapshot->generatedAt->copy()->utc(),
                'counts' => $counts,
            ]);

            return $run;
        } catch (Throwable $e) {
            $run->update([
                'status' => SyncStatus::Error,
                'finished_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            Log::error('Falha ao sincronizar o catálogo do servidor central', [
                'sync_run_id' => $run->id,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    /**
     * O que uma carga completa faria, sem gravar nada: o que seria removido do espelho
     * e quantos grupos o servidor central devolveria. É a pergunta do --full, feita antes pela tela.
     *
     * @return array{prune: array<string, int>, groups: int}
     */
    public function preview(): array
    {
        $snapshot = $this->client->fetchCatalog(null);

        return ['prune' => $this->pendingPrune($snapshot), 'groups' => count($snapshot->groups)];
    }

    private function lastSyncedThrough(): ?CarbonInterface
    {
        return SyncRun::query()
            ->where('status', SyncStatus::Success)
            ->whereNotNull('synced_through')
            ->orderByDesc('synced_through')
            ->value('synced_through');
    }

    /**
     * Quantos registros de cada espelho não vieram no snapshot (só tabelas com algo a remover).
     *
     * @return array<string, int>
     */
    private function pendingPrune(CatalogSnapshot $snapshot): array
    {
        $pending = [];

        foreach (array_keys(self::MIRRORS) as $key) {
            $count = $this->absent($key, $snapshot)->count();

            if ($count > 0) {
                $pending[$key] = $count;
            }
        }

        return $pending;
    }

    /** Linhas do espelho que não vieram no snapshot e podem ser apagadas. */
    private function absent(string $key, CatalogSnapshot $snapshot): Builder
    {
        [$model, $property] = self::MIRRORS[$key];
        $query = $model::whereNotIn('external_id', array_column($snapshot->{$property}, 'external_id'));

        // Evento com desligamento em curso nunca é apagado (ver sync()).
        return $key === 'events'
            ? $query->whereNot(fn (Builder $q) => $this->inProgressEvents($q))
            : $query;
    }

    /** Eventos cujo início já desativou o relé e o fim ainda não o religou. */
    private function inProgressEvents(Builder $query): Builder
    {
        return $query->whereNotNull('applied_start_at')->whereNull('applied_end_at');
    }

    /**
     * @return array<string, int>
     */
    private function persist(CatalogSnapshot $snapshot): array
    {
        return [
            'gates' => $this->upsert(Portaria::class, $snapshot->gates,
                ['name', 'description', 'active', 'removed', 'synced_at']),
            'groups' => $this->upsert(AccessGroup::class, $snapshot->groups,
                ['name', 'description', 'active', 'removed', 'synced_at']),
            'vehicles' => $this->upsert(Vehicle::class, $snapshot->vehicles,
                ['name', 'license_plate', 'model', 'removed', 'synced_at']),
            'staff' => $this->upsert(Staff::class, $snapshot->staff, ['name', 'removed', 'synced_at']),
            'group_gate_links' => $this->upsert(GroupGateLink::class, $snapshot->groupGateLinks,
                ['group_external_id', 'gate_external_id', 'removed', 'synced_at']),
            'tag_group_links' => $this->upsert(TagGroupLink::class, $this->normalizeLinks($snapshot->tagGroupLinks),
                ['binding_type', 'vehicle_external_id', 'staff_external_id', 'visitor_name', 'group_external_id', 'tag_code', 'active', 'starts_on', 'expires_on',
                    'removed', 'license_plate', 'model', 'brand', 'color', 'notes', 'synced_at']),
            'schedules' => $this->upsert(GroupSchedule::class, $snapshot->schedules,
                ['group_external_id', 'weekday', 'start_time', 'end_time', 'removed', 'synced_at']),
            'events' => $this->upsert(GateEvent::class, $snapshot->events,
                ['name', 'date', 'start_time', 'end_time', 'removed', 'synced_at']),
        ];
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $update
     */
    private function upsert(string $model, array $rows, array $update): int
    {
        if ($rows === []) {
            return 0;
        }

        $now = now();
        // Só as colunas que este espelho conhece: um campo novo no payload do servidor central
        // (ex.: antes de o servidor local ter a coluna) seria inserido e derrubaria o
        // sync com "Unknown column". '+' preserva removed vindo do servidor central; ausente ⇒ false.
        $known = array_flip(['external_id', ...$update]);
        $rows = array_map(
            fn (array $row) => array_intersect_key($row + ['removed' => false, 'synced_at' => $now], $known),
            $rows,
        );

        $model::upsert($rows, ['external_id'], $update);

        // Conta os registros do payload, não o retorno de upsert() (affected rows).
        // No MySQL, ON DUPLICATE KEY UPDATE reporta 2 por linha atualizada, o que
        // inflaria counts (o principal sinal de observabilidade do sync).
        return count($rows);
    }

    /**
     * Achata `vehicle_profile.*` (veículo externo do funcionário) para colunas do link e
     * garante que toda linha tenha o conjunto de colunas (null onde ausente), para o upsert
     * ter chaves uniformes independente do binding_type.
     *
     * @param  array<int, array<string, mixed>>  $links
     * @return array<int, array<string, mixed>>
     */
    private function normalizeLinks(array $links): array
    {
        return array_map(function (array $link) {
            // binding_type ausente/vazio é payload malformado: deixá-lo cair em
            // 'vehicle' por omissão classificaria um vínculo de funcionário como
            // veículo. Falha alto citando o external_id, coerente com a validação de
            // envelope do HttpCatalogClient.
            $bindingType = $link['binding_type'] ?? null;
            if (! is_string($bindingType) || trim($bindingType) === '') {
                $externalId = $link['external_id'] ?? '(sem external_id)';
                throw new RuntimeException("Vínculo do catálogo do servidor central sem 'binding_type' (external_id: {$externalId}).");
            }

            $profile = $link['vehicle_profile'] ?? null;
            unset($link['vehicle_profile']);

            if (is_array($profile)) {
                foreach (['license_plate', 'model', 'brand', 'color', 'notes'] as $field) {
                    $link[$field] = $profile[$field] ?? null;
                }
            }

            // As colunas são DATE: só a data, mesmo que o servidor central mande o instante ISO 8601
            // (MySQL estrito recusaria e derrubaria o sync inteiro).
            foreach (['starts_on', 'expires_on'] as $field) {
                if (isset($link[$field])) {
                    $link[$field] = Carbon::parse($link[$field])->toDateString();
                }
            }

            return $link + [
                'vehicle_external_id' => null,
                'staff_external_id' => null,
                'visitor_name' => null,
                'active' => true,
                'starts_on' => null,
                'expires_on' => null,
                'license_plate' => null,
                'model' => null,
                'brand' => null,
                'color' => null,
                'notes' => null,
            ];
        }, $links);
    }
}
