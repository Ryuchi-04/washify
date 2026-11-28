<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Database\Seeders\OrderSeeder;
use Database\Seeders\ServiceSeeder;
use Database\Seeders\UserSeeder;

class DatabaseSeeder extends Seeder

{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ServiceSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
