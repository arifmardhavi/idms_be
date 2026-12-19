<?php

namespace App\Http\Controllers;

use App\Http\Resources\RkapRtResource;
use App\Models\DetailRkapRt;
use App\Models\RkapRt;
use App\Services\RkapRtService;
use Illuminate\Http\Request;

class RkapRtController extends Controller
{
    public function index(RkapRtService $service)
    {
        $perPage = request()->get('per_page', 10);
        $search = request()->get('search');
        $sortBy = request()->get('sort_by', 'id');
        $sortOrder = request()->get('sort_order', 'desc');
        $tahunParam = request()->query('tahun');

        $allowedSort = ['id', 'judul', 'tahun', 'created_at'];
        if (!in_array($sortBy, $allowedSort)) { $sortBy = 'id'; }
        if (!in_array(strtolower($sortOrder), ['asc', 'desc'])) { $sortOrder = 'desc'; }
        if ($tahunParam !== null && (!is_numeric($tahunParam) || !preg_match('/^\d{4}$/', (string) $tahunParam))) {
            return response()->json(['success' => false, 'message' => 'Tahun must be a 4-digit number.'], 422);
        }

        $availableYears = RkapRt::query()->whereNotNull('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun')->map(fn ($y) => (int) $y)->values();
        $latestYear = $availableYears->first();
        $tahun = $tahunParam !== null ? (int) $tahunParam : ($latestYear ?? (int) now()->year);

        $query = RkapRt::with('detailRkapRt')->where('tahun', $tahun);
        if ($search) { $query->where(function ($q) use ($search) { $q->where('judul', 'like', "%{$search}%"); }); }
        $query->orderBy($sortBy, $sortOrder);

        $paginator = $query->paginate($perPage);
        $summary = $service->getSummary($tahun);

        return response()->json([
            'success' => true,
            'message' => 'RKAP retrieved successfully.',
            'data' => [$yearKey => RkapRtResource::collection(collect($paginator->items()))->resolve()],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'tahun' => $tahun,
                'tahun_terbaru' => $latestYear,
                'available_years' => $availableYears,
            ],
            'total' => [$yearKey => $summary],
        ]);
    }

    public function store(Request $request, RkapRtService $service)
    {
        $validated = $request->validate([
            'tahun' => 'required|integer|digits:4',
            'judul' => 'required|string|max:255',
            'data_periode' => 'required|array',
            'data_periode.*.periode' => 'required|integer|min:1|max:12',
            'data_periode.*.plan' => 'nullable|integer|min:0',
            'data_periode.*.actual' => 'nullable|integer|min:0',
        ]);
        $periodeList = collect($validated['data_periode'])->pluck('periode');
        if ($periodeList->duplicates()->isNotEmpty()) { return response()->json(['success' => false, 'message' => 'Periode tidak boleh duplikat.'], 422); }
        $rkap = $service->store($validated);
        return response()->json(['success' => true, 'message' => 'RKAP created successfully.', 'data' => new RkapRtResource($rkap)], 201);
    }

    public function show(string $id, RkapRtService $service)
    {
        $rkap = RkapRt::with('detailRkapRt')->find($id);
        if (!$rkap) { return response()->json(['success' => false, 'message' => 'RKAP not found.'], 404); }
        $summary = $service->getSummaryByRkap($rkap->id);
        return response()->json(['success' => true, 'message' => 'RKAP retrieved successfully.', 'data' => new RkapRtResource($rkap), 'total' => $summary]);
    }

    public function update(Request $request, string $id, RkapRtService $service)
    {
        $validated = $request->validate([
            'tahun' => 'required|integer|digits:4',
            'judul' => 'required|string|max:255',
            'data_periode' => 'required|array',
            'data_periode.*.periode' => 'required|integer|min:1|max:12',
            'data_periode.*.plan' => 'nullable|integer|min:0',
            'data_periode.*.actual' => 'nullable|integer|min:0',
        ]);
        $periodeList = collect($validated['data_periode'])->pluck('periode');
        if ($periodeList->duplicates()->isNotEmpty()) { return response()->json(['success' => false, 'message' => 'Periode tidak boleh duplikat.'], 422); }
        $rkap = RkapRt::find($id);
        if (!$rkap) { return response()->json(['success' => false, 'message' => 'RKAP not found.'], 404); }
        $rkap = $service->update($rkap, $validated);
        return response()->json(['success' => true, 'message' => 'RKAP updated successfully.', 'data' => new RkapRtResource($rkap)]);
    }

    public function destroy(string $id)
    {
        $rkap = RkapRt::find($id);
        if (!$rkap) { return response()->json(['success' => false, 'message' => 'RKAP not found.'], 404); }
        $rkap->delete();
        return response()->json(['success' => true, 'message' => 'RKAP deleted successfully.']);
    }

    public function updateActual(Request $request, string $id)
    {
        $rkap = RkapRt::find($id);
        if (!$rkap) { return response()->json(['success' => false, 'message' => 'RKAP not found.'], 404); }
        $validated = $request->validate(['periode' => 'required|integer|min:1|max:12', 'actual' => 'nullable|integer|min:0']);
        $detail = DetailRkapRt::where('rkap_rt_id', $rkap->id)->where('periode', $validated['periode'])->first();
        if (!$detail) {
            $detail = DetailRkapRt::create(['rkap_rt_id' => $rkap->id, 'periode' => $validated['periode'], 'plan' => 0, 'actual' => $validated['actual']]);
        } else { $detail->update(['actual' => $validated['actual']]); }
        return response()->json(['success' => true, 'message' => 'Actual updated successfully.', 'data' => ['id' => $rkap->id, 'periode' => $detail->periode, 'actual' => (int) $detail->actual]]);
    }
}
