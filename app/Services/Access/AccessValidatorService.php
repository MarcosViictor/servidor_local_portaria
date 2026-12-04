<?php

namespace App\Services\Access;

use App\DTO\AccessResult;
use App\Enums\AccessDecision;
use App\Enums\DenyReason;
use App\Models\AccessGroup;
use App\Models\GroupGateLink;
use App\Models\GroupSchedule;
use App\Models\Portaria;
use App\Models\TagGroupLink;

class AccessValidatorService
{
    public function validate(string $tagCode, int $portariaExternalId): AccessResult
    {
        // Portaria precisa existir no espelho e não estar removida.
        $portaria = Portaria::where('external_id', $portariaExternalId)->where('removed', false)->first();
        if ($portaria === null) {
            return new AccessResult(AccessDecision::Denied, DenyReason::GateNotAllowed->value, null);
        }
        if (! $portaria->active) {
            return new AccessResult(AccessDecision::Denied, DenyReason::GateInactive->value, null);
        }

        $now = now();
        $weekday = (string) $now->dayOfWeek; // 0=domingo .. 6=sábado, igual ao weekday do servidor central
        $currentTime = $now->format('H:i');

        $links = TagGroupLink::where('tag_code', $tagCode)
            ->where('active', true)
            ->where('removed', false)
            ->get();

        if ($links->isEmpty()) {
            return new AccessResult(AccessDecision::Denied, DenyReason::TagUnknown->value, null);
        }

        // A tag vale de starts_on (desde a meia-noite) até o fim do dia de expires_on, no
        // horário local. A decisão é local: nega mesmo com o sync parado, e o início não
        // depende de delta (o vínculo não muda no servidor central quando passa a valer à meia-noite).
        $today = $now->copy()->startOfDay();
        $links = $links->filter(fn (TagGroupLink $link) => $link->expires_on === null || $link->expires_on->gte($today));

        if ($links->isEmpty()) {
            return new AccessResult(AccessDecision::Denied, DenyReason::TagExpired->value, null);
        }

        // Vencidos já saíram: se sobrou só acesso futuro, o motivo é que ainda não começou.
        $links = $links->filter(fn (TagGroupLink $link) => $link->starts_on === null || $link->starts_on->lte($today));

        if ($links->isEmpty()) {
            return new AccessResult(AccessDecision::Denied, DenyReason::TagNotStarted->value, null);
        }

        // Caminho quente (portão aguardando): resolve com 2 consultas em lote
        // em vez de 2 por link. Semântica idêntica ao loop link-a-link.
        $groupIds = $links->pluck('group_external_id')->unique();

        // Grupos explicitamente inativos OU removidos não concedem acesso.
        // Grupo AUSENTE do espelho NÃO é bloqueado aqui — preserva o comportamento atual
        // (o validador nunca exigiu presença em access_groups).
        $blockedGroupIds = AccessGroup::whereIn('external_id', $groupIds)
            ->where(fn ($q) => $q->where('active', false)->orWhere('removed', true))
            ->pluck('external_id');

        $gateAllowedGroupIds = GroupGateLink::whereIn('group_external_id', $groupIds)
            ->whereNotIn('group_external_id', $blockedGroupIds)
            ->where('gate_external_id', $portariaExternalId)
            ->where('removed', false)
            ->pluck('group_external_id')
            ->flip(); // group_external_id => índice, para lookup O(1)

        $schedulesByGroup = GroupSchedule::whereIn('group_external_id', $gateAllowedGroupIds->keys())
            ->where('removed', false)
            ->get()
            ->groupBy('group_external_id');

        $hadGateAccess = false;

        foreach ($links as $link) {
            if (! $gateAllowedGroupIds->has($link->group_external_id)) {
                continue;
            }

            $hadGateAccess = true;

            $schedules = $schedulesByGroup->get($link->group_external_id, collect());

            // Grupo sem NENHUM horário = liberado 24/7 (decisão de negócio).
            if ($schedules->isEmpty()) {
                return new AccessResult(AccessDecision::Allowed, null, $link->external_id);
            }

            // Grupo COM horários: libera se "agora" cai numa janela do dia (mesmo dia
            // ou parte pré-meia-noite de um wrap) ou na cauda de um wrap do dia anterior.
            if ($this->isActiveNow($schedules, (int) $weekday, $currentTime)) {
                return new AccessResult(AccessDecision::Allowed, null, $link->external_id);
            }
        }

        if (! $hadGateAccess) {
            return new AccessResult(AccessDecision::Denied, DenyReason::GateNotAllowed->value, null);
        }

        return new AccessResult(AccessDecision::Denied, DenyReason::OutOfSchedule->value, null);
    }

    /**
     * Decide se "agora" (dia $weekday, hora $current em H:i) cai em alguma faixa do grupo.
     *
     * A ordem dos horários codifica a janela:
     *  - end > start  → janela do mesmo dia: liberado se start <= current <= end.
     *  - end < start  → faixa que cruza a meia-noite (wrap):
     *      · no dia da faixa, liberado se current >= start (parte antes da meia-noite);
     *      · no dia seguinte, liberado se current <= end (cauda depois da meia-noite).
     *  - end == start → não ocorre (o servidor central rejeita no cadastro).
     */
    private function isActiveNow($schedules, int $weekday, string $current): bool
    {
        $prev = ($weekday + 6) % 7;

        foreach ($schedules as $schedule) {
            $start = substr((string) $schedule->start_time, 0, 5);
            $end = substr((string) $schedule->end_time, 0, 5);
            $wraps = $end < $start;
            $day = (int) $schedule->weekday;

            if ($day === $weekday) {
                if (! $wraps && $current >= $start && $current <= $end) {
                    return true; // mesmo dia
                }
                if ($wraps && $current >= $start) {
                    return true; // parte antes da meia-noite
                }
            }

            if ($day === $prev && $wraps && $current <= $end) {
                return true; // cauda depois da meia-noite
            }
        }

        return false;
    }
}
