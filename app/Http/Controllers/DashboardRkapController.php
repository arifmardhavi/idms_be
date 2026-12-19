<?php

namespace App\Http\Controllers;

use App\Services\DashboardRkapService;
use Illuminate\Http\Request;

class DashboardRkapController extends Controller
{
    public function index(Request $request, DashboardRkapService $service)
    {
        $usd = $request->get('usd');
        $tahunParam = $request->query('tahun');

        if ($usd && (!is_numeric($usd) || $usd <= 0)) {
            return response()->json([
                'success' => false,
                'message' => 'USD must be a positive number'
            ], 422);
        }

        if ($tahunParam !== null && (!is_numeric($tahunParam) || !preg_match('/^\d{4}$/', (string) $tahunParam))) {
            return response()->json([
                'success' => false,
                'message' => 'Tahun must be a 4-digit number.'
            ], 422);
        }

        $availableYears = $service->getAvailableYears();
        $latestYear = $availableYears[0] ?? null;
        $tahun = $tahunParam !== null ? (int) $tahunParam : ($latestYear ?? (int) now()->year);
        return response()->json([
            'success' => true,
            'message' => 'Dashboard RKAP retrieved successfully.',
            'data' => $service->getData($usd, $tahun),
            'meta' => [
                'currency' => $usd ? 'USD' : 'IDR',
                'rate' => $usd ? (float) $usd : null,
                'tahun' => $tahun,
                'tahun_terbaru' => $latestYear,
                'available_years' => $availableYears,
            ]
        ]);
    }

    public function store(Request $request) {}
    public function show(string $id) {}
    public function update(Request $request, string $id) {}
    public function destroy(string $id) {}
}
