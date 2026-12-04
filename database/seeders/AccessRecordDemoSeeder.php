<?php

namespace Database\Seeders;

use App\Models\AccessRecord;
use Illuminate\Database\Seeder;

class AccessRecordDemoSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            ['tag_code' => 'TAG-0001', 'portaria_external_id' => 1, 'decision' => 'allowed', 'type' => 'tag', 'operator' => null],
            ['tag_code' => 'TAG-0002', 'portaria_external_id' => 1, 'decision' => 'denied', 'type' => 'tag', 'operator' => null],
            ['tag_code' => null, 'portaria_external_id' => 2, 'decision' => 'allowed', 'type' => 'manual', 'operator' => 'Operador Portaria'],
        ];

        foreach ($samples as $i => $sample) {
            AccessRecord::create($sample + ['decided_at' => now()->subMinutes(($i + 1) * 5)]);
        }
    }
}
