<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'id' => 1,
                'uuid' => Str::uuid(),
                'name' => 'superadmin',
                'slug' => 'superadmin',
            ],
            [
                'id' => '2',
                'uuid' => Str::uuid(),
                'name' => 'buyer',
                'slug' => 'buyer',
            ],
            [
                'id' => 3,
                'uuid' => Str::uuid(),
                'name' => 'seller',
                'slug' => 'seller',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
