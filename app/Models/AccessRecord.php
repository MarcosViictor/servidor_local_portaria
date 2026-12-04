<?php

namespace App\Models;

use App\DTO\AccessResult;
use App\Enums\AccessDecision;
use App\Enums\AccessType;
use App\Enums\BindingType;
use App\Enums\DenyReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessRecord extends Model
{
    protected $fillable = [
        'tag_code', 'portaria_external_id', 'tag_binding_external_id',
        'tag_group_link_external_id', 'decision', 'type',
        'operator', 'deny_reason', 'decided_at',
    ];

    protected $casts = [
        'decision' => AccessDecision::class,
        'type' => AccessType::class,
        'decided_at' => 'datetime',
        'sent_to_central_at' => 'datetime',
    ];

    public function portaria(): BelongsTo
    {
        return $this->belongsTo(Portaria::class, 'portaria_external_id', 'external_id');
    }

    public function tagGroupLink(): BelongsTo
    {
        return $this->belongsTo(TagGroupLink::class, 'tag_group_link_external_id', 'external_id');
    }

    /**
     * Quem passou, para as listas de acesso: [ícone Phosphor, nome, linha secundária].
     * Carregue tagGroupLink.staff e tagGroupLink.vehicle antes, para não cair em N+1.
     *
     * @return array{0:string,1:string,2:string}
     */
    public function identification(): array
    {
        $link = $this->tagGroupLink;

        return match (true) {
            $this->type === AccessType::Manual => ['ph-hand-tap', 'Abertura manual', (string) $this->operator],
            $link?->binding_type === BindingType::Staff => ['ph-user', $link->staff?->name ?? 'Funcionário', ''],
            $link?->binding_type === BindingType::Vehicle => [
                'ph-car-simple',
                $link->vehicle?->name ?? $link->model ?? 'Veículo',
                (string) ($link->vehicle?->license_plate ?? $link->license_plate),
            ],
            $link?->binding_type === BindingType::Visitor => [
                'ph-identification-badge',
                $link->visitor_name ?? 'Visitante',
                (string) $link->license_plate,
            ],
            default => ['ph-tag', 'Tag sem cadastro', (string) $this->tag_code],
        };
    }

    /** Texto do motivo da negação para as listas; código desconhecido aparece como veio. */
    public function denyReasonLabel(): ?string
    {
        if ($this->deny_reason === null) {
            return null;
        }

        return DenyReason::tryFrom($this->deny_reason)?->label() ?? $this->deny_reason;
    }

    public static function logDecision(string $tagCode, int $portariaExternalId, AccessResult $result): void
    {
        self::create([
            'tag_code' => $tagCode,
            'portaria_external_id' => $portariaExternalId,
            'tag_group_link_external_id' => $result->tagGroupLinkExternalId,
            'decision' => $result->decision,
            'type' => AccessType::Tag,
            'deny_reason' => $result->denyReason,
            'decided_at' => now(),
        ]);
    }

    public static function logManualOpen(
        string $operator,
        int $portariaExternalId,
        AccessDecision $decision,
        ?string $denyReason = null,
    ): void {
        self::create([
            'tag_code' => null,
            'portaria_external_id' => $portariaExternalId,
            'operator' => $operator,
            'decision' => $decision,
            'type' => AccessType::Manual,
            'deny_reason' => $denyReason,
            'decided_at' => now(),
        ]);
    }
}
