<?php

namespace Tests\Unit;

use App\Models\GateSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GateScheduleModelTest extends TestCase
{
    use RefreshDatabase;

    private function make(array $attrs = []): GateSchedule
    {
        return GateSchedule::create(array_merge([
            'portaria_external_id' => 1, 'name' => 'Entrada',
            'start_time' => '07:00', 'end_time' => '08:00',
            'weekdays' => [1, 2, 3, 4, 5], 'active' => true,
        ], $attrs));
    }

    public function test_casts_weekdays_array_e_active_bool(): void
    {
        $s = $this->make()->fresh();

        $this->assertSame([1, 2, 3, 4, 5], $s->weekdays);
        $this->assertIsBool($s->active);
        $this->assertSame('07:00', $s->start_time->format('H:i'));
    }

    public function test_scope_active_filtra(): void
    {
        $this->make(['active' => true]);
        $this->make(['active' => false, 'name' => 'Inativa']);

        $this->assertSame(1, GateSchedule::active()->count());
    }
}
