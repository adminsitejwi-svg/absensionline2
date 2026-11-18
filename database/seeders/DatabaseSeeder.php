<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['nama' => 'Administrator'],
            [
                'no_hp' => '081200000001',
                'password' => 'password',
                'role' => 'administrator',
                'status' => true,
            ]
        );

        User::updateOrCreate(
            ['nama' => 'Jamaah Contoh'],
            [
                'no_hp' => '081200000002',
                'password' => 'password',
                'role' => 'user',
                'status' => true,
            ]
        );
    }
}
