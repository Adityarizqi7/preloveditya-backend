<?php

namespace Database\Seeders;

use App\Models\Province;
use App\Models\Regency;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RegencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $file = fopen(database_path('data/regencies.csv'), 'r');

        $provinces = Province::pluck('id', 'code');

        $batch = [];

        while (($row = fgetcsv($file)) !== false) {

            $batch[] = [
                'code' => trim($row[0]),
                'province_id' => $row[1] ?? null,
                'name' => trim($row[2]),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batch) === 1000) {
                Regency::insert($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            Regency::insert($batch);
        }

        fclose($file);
    }
}
