<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Village;
use App\Models\District;

class VillageSeeder extends Seeder
{
    public function run(): void
    {
        $file = fopen(database_path('data/villages.csv'), 'r');

        $districts = District::pluck('id', 'code');

        $batch = [];

        while (($row = fgetcsv($file)) !== false) {

            if (empty($row) || count($row) < 3) continue;

            $code = trim($row[0]);
            $districtCode = trim($row[1]);

            // 🔥 HANDLE NAMA YANG ADA KOMA
            $name = trim(implode(',', array_slice($row, 2)));

            $batch[] = [
                'code' => $code,
                'district_id' => $districtCode,
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batch) === 1000) {
                Village::insert($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            Village::insert($batch);
        }

        fclose($file);
    }
}