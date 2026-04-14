<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\District;
use App\Models\Regency;

class DistrictSeeder extends Seeder
{
    public function run(): void
    {
        $file = fopen(database_path('data/districts.csv'), 'r');

        // mapping: code → id
        $regencies = Regency::pluck('id', 'code');

        $batch = [];

        while (($row = fgetcsv($file)) !== false) {

            if (empty($row)) continue;

            // [$code, $regencyCode, $name] = explode(',', $row);

            $batch[] = [
                'code' => trim($row[0]),
                'regency_id' => $row[1] ?? null,
                'name' => trim($row[2]),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batch) === 1000) {
                District::insert($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            District::insert($batch);
        }

        fclose($file);
    }
}