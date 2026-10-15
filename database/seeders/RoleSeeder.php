<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'customer' => 'Klant',
            'admin' => 'Beheerder',
            'driver' => 'Chauffeur',
            'system_admin' => 'Systeembeheerder',
        ];

        foreach ($roles as $name => $displayName) {
            Role::updateOrCreate(
                ['name' => $name],
                ['display_name' => $displayName]
            );
        }
    }
}
