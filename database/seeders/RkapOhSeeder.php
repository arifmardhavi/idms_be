<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RkapOh;
use App\Models\DetailRkapOh;

class RkapOhSeeder extends Seeder
{
    public function run(): void
    {
        $rkapList = [
            ['judul' => 'RKAP OH 2024', 'tahun' => 2024],
            ['judul' => 'RKAP OH 2025', 'tahun' => 2025],
            ['judul' => 'RKAP OH 2026', 'tahun' => 2026],
        ];

        foreach ($rkapList as $item) {
            $rkap = RkapOh::create([
                'judul' => $item['judul'],
                'tahun' => $item['tahun'],
            ]);

            $details = collect(range(1, 12))->map(function ($periode) use ($rkap) {
                $plan = rand(1000000, 5000000);
                $actual = rand(500000, $plan);

                return [
                    'rkap_oh_id' => $rkap->id,
                    'periode' => $periode,
                    'plan' => $plan,
                    'actual' => $actual,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            DetailRkapOh::insert($details);
        }
    }
}
