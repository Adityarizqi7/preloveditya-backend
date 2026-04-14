<?php

namespace Database\Seeders;

use App\Models\Province;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProvinceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $file = fopen(database_path('data/provinces.csv'), 'r');

        $batch = [];

        while (($row = fgetcsv($file)) !== false) {
            
            $batch[] = [
                'code' => trim($row[0]),
                'name' => trim($row[1]),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batch) === 1000) {
                Province::insert($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            Province::insert($batch);
        }

        fclose($file);
    }
}
