<?php

namespace Database\Seeders;

use App\Models\CrateType;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Gebruikersrollen
        |--------------------------------------------------------------------------
        */

        $roles = [
            'system_admin' => 'Systeembeheerder',
            'admin' => 'Beheerder',
            'customer' => 'Klant',
            'driver' => 'Chauffeur',
        ];

        foreach ($roles as $name => $displayName) {
            Role::updateOrCreate(
                ['name' => $name],
                ['display_name' => $displayName],
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Standaardbaktypes
        |--------------------------------------------------------------------------
        |
        | Waarborgbedragen worden opgeslagen in eurocenten.
        | Nieuwe baktypes kunnen later door de beheerder
        | worden toegevoegd via het beheerdersportaal.
        |
        */

        $crateTypes = [
            ['name' => 'Blauw T', 'deposit_cents' => 90],
            ['name' => 'Groen 136', 'deposit_cents' => 386],
            ['name' => 'Groen 186', 'deposit_cents' => 386],
            ['name' => 'Groen 246', 'deposit_cents' => 386],
        ];

        foreach ($crateTypes as $crateType) {
            CrateType::firstOrCreate(
                ['name' => $crateType['name']],
                [
                    'deposit_cents' => $crateType['deposit_cents'],
                    'is_active' => true,
                ],
            );
        }
    }
}
