<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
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
    }
}
