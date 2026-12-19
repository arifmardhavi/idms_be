<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RkapTa;
use App\Models\DetailRkapTa;

class RkapTaSeeder extends Seeder
{
    public function run(): void
    {
        $rkapList = [
            ['judul' => 'RKAP TA 2024', 'tahun' => 2024],
            ['judul' => 'RKAP TA 2025', 'tahun' => 2025],
            ['judul' => 'RKAP TA 2026', 'tahun' => 2026],
        ];

        foreach ($rkapList as $item) {
            $rkap = RkapTa::create([
                'judul' => $item['judul'],
                'tahun' => $item['tahun'],
            ]);

            $details = collect(range(1, 12))->map(function ($periode) use ($rkap) {
                $plan = rand(1000000, 5000000);
                $actual = rand(500000, $plan);

                return [
                    'rkap_ta_id' => $rkap->id,
                    'periode' => $periode,
                    'plan' => $plan,
                    'actual' => $actual,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            DetailRkapTa::insert($details);
        }
    }
}
