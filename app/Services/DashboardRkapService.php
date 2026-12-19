<?php

namespace App\Services;

use App\Models\DetailRkapTa;
use App\Models\DetailRkapOh;
use App\Models\DetailRkapRt;
use App\Models\DetailRkapNr;
use App\Models\RkapNr;
use App\Models\RkapOh;
use App\Models\RkapRt;
use App\Models\RkapTa;

class DashboardRkapService
{
    public function getData($usd = null, $tahun = null): array
    {
        $taIds = $this->masterIds(RkapTa::class, $tahun);
        $ohIds = $this->masterIds(RkapOh::class, $tahun);
        $rtIds = $this->masterIds(RkapRt::class, $tahun);
        $nrIds = $this->masterIds(RkapNr::class, $tahun);

        $ta = $this->groupByPeriode(DetailRkapTa::class, 'rkap_ta_id', $taIds, $usd);
        $oh = $this->groupByPeriode(DetailRkapOh::class, 'rkap_oh_id', $ohIds, $usd);
        $rt = $this->groupByPeriode(DetailRkapRt::class, 'rkap_rt_id', $rtIds, $usd);
        $nr = $this->groupByPeriode(DetailRkapNr::class, 'rkap_nr_id', $nrIds, $usd);

        $totalTa = $this->getTotal($ta);
        $totalOh = $this->getTotal($oh);
        $totalRt = $this->getTotal($rt);
        $totalNr = $this->getTotal($nr);

        $totalPerPeriode = $this->getTotalPerPeriode($ta, $oh, $rt, $nr);

        return [
            'rkap_ta' => $ta,
            'rkap_oh' => $oh,
            'rkap_rt' => $rt,
            'rkap_nr' => $nr,
            'total_per_periode' => $totalPerPeriode,
            'rkap_ta_kumulatif' => $this->cumulative($ta),
            'rkap_oh_kumulatif' => $this->cumulative($oh),
            'rkap_rt_kumulatif' => $this->cumulative($rt),
            'rkap_nr_kumulatif' => $this->cumulative($nr),
            'total_per_periode_kumulatif' => $this->cumulative($totalPerPeriode, true),
            'all_rkap' => [
                'rkap_ta' => $totalTa,
                'rkap_oh' => $totalOh,
                'rkap_rt' => $totalRt,
                'rkap_nr' => $totalNr,
            ]
        ];
    }

    public function getAvailableYears(): array
    {
        return collect()
            ->merge(RkapTa::query()->whereNotNull('tahun')->pluck('tahun'))
            ->merge(RkapOh::query()->whereNotNull('tahun')->pluck('tahun'))
            ->merge(RkapRt::query()->whereNotNull('tahun')->pluck('tahun'))
            ->merge(RkapNr::query()->whereNotNull('tahun')->pluck('tahun'))
            ->map(fn ($year) => (int) $year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    private function masterIds(string $model, $tahun = null): array
    {
        $query = $model::query();
        if ($tahun !== null) {
            $query->where('tahun', $tahun);
        }

        return $query->pluck('id')->all();
    }

    private function groupByPeriode($model, string $foreignKey, array $masterIds, $usd = null): array
    {
        $rows = $model::selectRaw('periode, SUM(plan) as plan, SUM(actual) as actual')
            ->whereIn($foreignKey, $masterIds)
            ->groupBy('periode')
            ->get()
            ->keyBy('periode');

        return collect(range(1, 12))->map(function ($periode) use ($rows, $usd) {
            $plan = (float) ($rows[$periode]->plan ?? 0);
            $actual = (float) ($rows[$periode]->actual ?? 0);

            if ($usd) {
                $plan = $plan / $usd;
                $actual = $actual / $usd;
            }

            return [
                'periode' => $periode,
                'plan' => round($plan, 2),
                'actual' => round($actual, 2),
                'selisih' => $this->calculatePercent($plan, $actual),
            ];
        })->values()->toArray();
    }

    private function getTotal(array $data): array
    {
        $plan = collect($data)->sum('plan');
        $actual = collect($data)->sum('actual');

        return [
            'plan' => round($plan, 2),
            'actual' => round($actual, 2),
            'selisih' => $this->calculatePercent($plan, $actual),
        ];
    }

    private function calculatePercent($plan, $actual): float
    {
        return $plan > 0
            ? round((($plan - $actual) / $plan) * 100, 2)
            : 0;
    }

    private function cumulative(array $data, bool $swapped = false): array
    {
        $cumPlan = 0;
        $cumActual = 0;

        return collect($data)->map(function ($item) use (&$cumPlan, &$cumActual, $swapped) {
            $cumPlan += $item['plan'];
            $cumActual += $item['actual'];

            return [
                'periode' => $item['periode'],
                'plan' => round($cumPlan, 2),
                'actual' => round($cumActual, 2),
                'selisih' => $swapped
                    ? $this->calculatePercent($cumActual, $cumPlan)
                    : $this->calculatePercent($cumPlan, $cumActual),
            ];
        })->values()->toArray();
    }

    private function getTotalPerPeriode(array $ta, array $oh, array $rt, array $nr): array
    {
        return collect(range(1, 12))->map(function ($periode) use ($ta, $oh, $rt, $nr) {
            $plan =
                ($ta[$periode - 1]['plan'] ?? 0) +
                ($oh[$periode - 1]['plan'] ?? 0) +
                ($rt[$periode - 1]['plan'] ?? 0) +
                ($nr[$periode - 1]['plan'] ?? 0);

            $actual =
                ($ta[$periode - 1]['actual'] ?? 0) +
                ($oh[$periode - 1]['actual'] ?? 0) +
                ($rt[$periode - 1]['actual'] ?? 0) +
                ($nr[$periode - 1]['actual'] ?? 0);

            return [
                'periode' => $periode,
                'plan' => round($plan, 2),
                'actual' => round($actual, 2),
                'selisih' => $this->calculatePercent($actual, $plan),
            ];
        })->toArray();
    }
}
