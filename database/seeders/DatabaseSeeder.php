<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya akun admin. Tidak ada Test User.
        $this->call(AdminSeeder::class);
    }
}   