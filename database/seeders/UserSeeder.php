<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Password di-hash otomatis oleh cast 'hashed' pada model User.
        User::create([
            'name' => 'Admin Washify',
            'email' => 'admin@washify.test',
            'password' => 'admin12345',
            'phone' => '081200000001',
            'address' => 'Jl. Merdeka No. 1, Palembang',
            'role' => 'admin',
        ]);

        $customers = [
            ['Budi Santoso',    'budi@washify.test',  '081234500001', 'Jl. Sudirman No. 12, Palembang'],
            ['Siti Rahmawati',  'siti@washify.test',  '081234500002', 'Jl. Kenanga No. 7, Palembang'],
            ['Andi Pratama',    'andi@washify.test',  '081234500003', 'Perumahan Griya Asri Blok C3, Palembang'],
            ['Dewi Lestari',    'dewi@washify.test',  '081234500004', 'Jl. Melati No. 25, Palembang'],
            ['Rizky Maulana',   'rizky@washify.test', '081234500005', 'Jl. Veteran No. 88, Palembang'],
        ];

        foreach ($customers as [$name, $email, $phone, $address]) {
            User::create([
                'name' => $name,
                'email' => $email,
                'password' => 'customer12345',
                'phone' => $phone,
                'address' => $address,
                'role' => 'customer',
            ]);
        }
    }
}
