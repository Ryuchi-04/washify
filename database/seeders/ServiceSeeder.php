<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['Cuci Kering',       'Pakaian dicuci bersih dan dikeringkan, tanpa setrika.',                  6000,  'kg',     2],
            ['Cuci Setrika',      'Pakaian dicuci, dikeringkan, disetrika, dan dilipat rapi.',               8000,  'kg',     3],
            ['Setrika Saja',      'Layanan setrika untuk pakaian yang sudah bersih.',                        5000,  'kg',     2],
            ['Laundry Express',   'Cuci dan setrika kilat, selesai dalam 1 hari.',                           12000, 'kg',     1],
            ['Laundry Sepatu',    'Pembersihan sepatu menyeluruh dengan perawatan khusus.',                  35000, 'pasang', 3],
            ['Laundry Bed Cover', 'Cuci bed cover, selimut, dan sprei ukuran besar.',                        40000, 'pcs',    3],
        ];

        foreach ($services as [$name, $description, $price, $unit, $days]) {
            Service::create([
                'service_name' => $name,
                'description' => $description,
                'price' => $price,
                'unit' => $unit,
                'estimated_days' => $days,
                'is_active' => true,
            ]);
        }
    }
}
