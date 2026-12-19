<?php

namespace App\Services;

use App\Models\DetailRkapNr;
use App\Models\RkapNr;
use Illuminate\Support\Facades\DB;

class RkapNrService
{
    public function getSummary(?int $tahun = null): array
    {
        $detailQuery = DetailRkapNr::query()->when($tahun !== null, function ($query) use ($tahun) {
            $query->whereIn('rkap_nr_id', RkapNr::where('tahun', $tahun)->select('id'));
        });

        $grandTotal = (clone $detailQuery)
            ->selectRaw('SUM(plan) as total_plan, SUM(actual) as total_actual')
            ->first();

        $totalPerPeriod = (clone $detailQuery)
            ->select('periode', DB::raw('SUM(plan) as total_plan'), DB::raw('SUM(actual) as total_actual'))
            ->groupBy('periode')
            ->get()
            ->keyBy('periode');

        $formatted = collect(range(1, 12))->map(function ($periode) use ($totalPerPeriod) {
            $row = $totalPerPeriod->get($periode);
            return [
                'periode' => $periode,
                'total_plan' => (int) ($row->total_plan ?? 0),
                'total_actual' => (int) ($row->total_actual ?? 0),
            ];
        })->values();

        return [
            'total_all_periode' => [
                'total_plan' => (int) ($grandTotal->total_plan ?? 0),
                'total_actual' => (int) ($grandTotal->total_actual ?? 0),
            ],
            'total_per_periode' => $formatted,
        ];
    }

    public function store(array $data): RkapNr
    {
        return DB::transaction(function () use ($data) {
            $rkap = RkapNr::create([
                'judul' => $data['judul'],
                'tahun' => $data['tahun'],
            ]);

            $details = collect($data['data_periode'])->map(function ($item) use ($rkap) {
                return [
                    'rkap_nr_id' => $rkap->id,
                    'periode' => $item['periode'],
                    'plan' => $item['plan'] ?? 0,
                    'actual' => $item['actual'] ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            DetailRkapNr::insert($details);
            return $rkap->load('detailRkapNr');
        });
    }

    public function getSummaryByRkap(int $rkapId): array
    {
        $grandTotal = DetailRkapNr::where('rkap_nr_id', $rkapId)
            ->selectRaw('SUM(plan) as total_plan, SUM(actual) as total_actual')
            ->first();

        $totalPerPeriod = DetailRkapNr::where('rkap_nr_id', $rkapId)
            ->select('periode', DB::raw('SUM(plan) as total_plan'), DB::raw('SUM(actual) as total_actual'))
            ->groupBy('periode')
            ->get()
            ->keyBy('periode');

        $formatted = collect(range(1, 12))->map(function ($periode) use ($totalPerPeriod) {
            $row = $totalPerPeriod->get($periode);
            return [
                'periode' => $periode,
                'total_plan' => (int) ($row->total_plan ?? 0),
                'total_actual' => (int) ($row->total_actual ?? 0),
            ];
        })->values();

        return [
            'total_all_periode' => [
                'total_plan' => (int) ($grandTotal->total_plan ?? 0),
                'total_actual' => (int) ($grandTotal->total_actual ?? 0),
            ],
            'total_per_periode' => $formatted,
        ];
    }

    public function update($rkap, array $data)
    {
        return DB::transaction(function () use ($rkap, $data) {
            $rkap->update([
                'judul' => $data['judul'],
                'tahun' => $data['tahun'],
            ]);

            DetailRkapNr::where('rkap_nr_id', $rkap->id)->delete();
            $input = collect($data['data_periode'])->keyBy('periode');
            $details = collect(range(1, 12))->map(function ($periode) use ($input, $rkap) {
                return [
                    'rkap_nr_id' => $rkap->id,
                    'periode' => $periode,
                    'plan' => $input[$periode]['plan'] ?? 0,
                    'actual' => $input[$periode]['actual'] ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            DetailRkapNr::insert($details);
            return $rkap->load('detailRkapNr');
        });
    }
}
