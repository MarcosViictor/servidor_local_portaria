<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OperatorUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'operador@portaria.local'],
            [
                'name' => 'Operador Portaria',
                'password' => Hash::make('portaria'),
                'role' => 'operator',
                'active' => true,
            ],
        );
    }
}
