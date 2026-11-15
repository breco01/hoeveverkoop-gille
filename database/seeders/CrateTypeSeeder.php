<?php

namespace Database\Seeders;

use App\Models\CrateType;
use Illuminate\Database\Seeder;

class CrateTypeSeeder extends Seeder
{
    public function run(): void
    {
        $crateTypes = [
            ['name' => 'Groen 136', 'deposit_cents' => 386],
            ['name' => 'Groen 186', 'deposit_cents' => 386],
            ['name' => 'Groen 246', 'deposit_cents' => 386],
            ['name' => 'Blauw T', 'deposit_cents' => 90],
        ];

        foreach ($crateTypes as $crateType) {
            CrateType::firstOrCreate(
                ['name' => $crateType['name']],
                [
                    'deposit_cents' => $crateType['deposit_cents'],
                    'is_active' => true,
                ]
            );
        }
    }
}
