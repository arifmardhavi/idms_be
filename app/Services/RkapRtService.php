<?php

namespace App\Services;

use App\Models\DetailRkapRt;
use App\Models\RkapRt;
use Illuminate\Support\Facades\DB;

class RkapRtService
{
    public function getSummary(?int $tahun = null): array
    {
        $detailQuery = DetailRkapRt::query()->when($tahun !== null, function ($query) use ($tahun) {
            $query->whereIn('rkap_rt_id', RkapRt::where('tahun', $tahun)->select('id'));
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

    public function store(array $data): RkapRt
    {
        return DB::transaction(function () use ($data) {
            $rkap = RkapRt::create([
                'judul' => $data['judul'],
                'tahun' => $data['tahun'],
            ]);

            $details = collect($data['data_periode'])->map(function ($item) use ($rkap) {
                return [
                    'rkap_rt_id' => $rkap->id,
                    'periode' => $item['periode'],
                    'plan' => $item['plan'] ?? 0,
                    'actual' => $item['actual'] ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            DetailRkapRt::insert($details);
            return $rkap->load('detailRkapRt');
        });
    }

    public function getSummaryByRkap(int $rkapId): array
    {
        $grandTotal = DetailRkapRt::where('rkap_rt_id', $rkapId)
            ->selectRaw('SUM(plan) as total_plan, SUM(actual) as total_actual')
            ->first();

        $totalPerPeriod = DetailRkapRt::where('rkap_rt_id', $rkapId)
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

            DetailRkapRt::where('rkap_rt_id', $rkap->id)->delete();
            $input = collect($data['data_periode'])->keyBy('periode');
            $details = collect(range(1, 12))->map(function ($periode) use ($input, $rkap) {
                return [
                    'rkap_rt_id' => $rkap->id,
                    'periode' => $periode,
                    'plan' => $input[$periode]['plan'] ?? 0,
                    'actual' => $input[$periode]['actual'] ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->toArray();

            DetailRkapRt::insert($details);
            return $rkap->load('detailRkapRt');
        });
    }
}
