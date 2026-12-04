<?php

namespace App\Enums;

/**
 * Motivos de negação. Os valores são o contrato com o Raspberry (`reason` da resposta)
 * e com o servidor central (`deny_reason` do log) — não renomeie um caso existente.
 */
enum DenyReason: string
{
    case TagExpired = 'tag_expired';
    case TagNotStarted = 'tag_not_started';
    case TagUnknown = 'tag_unknown';
    case OutOfSchedule = 'out_of_schedule';
    case GateNotAllowed = 'gate_not_allowed';
    case GateInactive = 'gate_inactive';
    case RaspberryFailure = 'falha_raspberry';

    public function label(): string
    {
        return match ($this) {
            self::TagExpired => 'Tag expirada',
            self::TagNotStarted => 'Acesso ainda não começou',
            self::TagUnknown => 'Tag não cadastrada',
            self::OutOfSchedule => 'Fora do horário',
            self::GateNotAllowed => 'Portaria não liberada para a tag',
            self::GateInactive => 'Portaria inativa',
            self::RaspberryFailure => 'Falha ao acionar o portão',
        };
    }
}
