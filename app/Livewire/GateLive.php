<?php

namespace App\Livewire;

use App\Services\Access\GateAutomationService;
use Livewire\Component;

/**
 * Cena, sensores e fechamento automático da tela Portaria, relidos do Pico a cada segundo.
 * Fica separado do GatePanel para o poll de 1s não recarregar agendamentos e acessos.
 */
class GateLive extends Component
{
    public function render(GateAutomationService $automation)
    {
        return view('livewire.gate-live', ['gate' => $automation->status()]);
    }
}
