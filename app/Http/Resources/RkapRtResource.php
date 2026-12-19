<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RkapRtResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $details = $this->detailRkapRt->keyBy('periode');

        $dataPeriode = collect(range(1, 12))->map(function ($periode) use ($details) {

            $plan = $details[$periode]->plan ?? 0;
            $actual = $details[$periode]->actual ?? 0;

            return [
                'periode' => $periode,
                'plan' => $plan,
                'actual' => $actual,
                'selisih' => $plan - $actual,
            ];
        });

        $totalPlan = $dataPeriode->sum('plan');
        $totalActual = $dataPeriode->sum('actual');

        return [
            'id' => $this->id,
            'tahun' => $this->tahun !== null ? (int) $this->tahun : null,
            'judul' => $this->judul,
            'data_periode' => $dataPeriode->values(),
            'total_value' => [
                'plan' => $totalPlan,
                'actual' => $totalActual,
                'selisih' => $totalPlan - $totalActual,
            ],
        ];
    }
}
