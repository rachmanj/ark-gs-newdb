<?php

namespace App\Http\Controllers;

use App\Models\History;
use App\Services\DashboardAggregationCache;
use App\Services\MonthlyHistoryCaptureService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class HistoryController extends Controller
{
    public function index()
    {
        $projects = ['017C', '021C', '022C', '023C', '025C', '026C', 'APS'];

        return view('history.index', compact('projects'));
    }

    public function store(Request $request)
    {
        $validated_data = $request->validate([
            'date' => 'required',
            'periode' => 'required',
            'gs_type' => 'required',
            'project_code' => 'required',
            'amount' => 'required',
        ]);

        History::create(array_merge($validated_data, ['remarks' => $request->remarks]));
        $this->invalidateDashboardCachesForHistory($validated_data);

        return redirect()->route('history.index')->with('success', 'History created successfully.');
    }

    public function edit($id)
    {
        $history = History::findOrFail($id);
        // $projects = Http::get('http://localhost:5000/projects')->json()['data'];
        $projects = ['017C', '021C', '022C', '023C', '025C', 'APS'];

        return view('history.edit', compact('history', 'projects'));
    }

    public function update(Request $request, $id)
    {
        $validated_data = $request->validate([
            'date' => 'required',
            'periode' => 'required',
            'gs_type' => 'required',
            'project_code' => 'required',
            'amount' => 'required',
        ]);

        History::findOrFail($id)->update(array_merge($validated_data, ['remarks' => $request->remarks]));
        $this->invalidateDashboardCachesForHistory($validated_data);

        return redirect()->route('history.index')->with('success', 'History updated successfully.');
    }

    public function destroy($id)
    {
        $history = History::findOrFail($id);
        $this->invalidateDashboardCachesForHistory([
            'date' => $history->date,
            'periode' => $history->periode,
        ]);
        $history->delete();

        return redirect()->route('history.index')->with('success', 'History deleted successfully.');
    }

    public function data()
    {
        $list = History::orderBy('periode', 'asc')
            ->orderBy('date', 'desc')
            ->orderBy('gs_type', 'asc')
            ->orderBy('project_code', 'asc')
            ->get();

        return datatables()->of($list)
            ->editColumn('date', function ($list) {
                if ($list->periode === 'monthly') {
                    return date('F Y', strtotime($list->date));
                } else {
                    return date('Y', strtotime($list->date));
                }
            })
            ->editColumn('amount', function ($list) {
                return number_format($list->amount, 0);
            })
            ->addIndexColumn()
            ->addColumn('action', 'history.action')
            ->rawColumns(['action'])
            ->toJson();
    }

    public function generate_monthly(Request $request, MonthlyHistoryCaptureService $monthlyHistoryCapture)
    {
        $request->validate([
            'capture_date' => 'required',
        ]);

        $monthlyHistoryCapture->captureFromDailyDashboard($request->capture_date);
        DashboardAggregationCache::forgetMonthly(Carbon::parse($request->capture_date)->format('Y-m'));
        DashboardAggregationCache::forgetYearlyLive();
        DashboardAggregationCache::forgetDaily();

        return redirect()->route('history.index')->with('success', 'History generate successfully.');
    }

    private function invalidateDashboardCachesForHistory(array $validated): void
    {
        $date = Carbon::parse($validated['date']);

        if (($validated['periode'] ?? null) === 'monthly') {
            DashboardAggregationCache::forgetMonthly($date->format('Y-m'));
        }

        if (($validated['periode'] ?? null) === 'yearly') {
            DashboardAggregationCache::forgetYearlyHistory($date->year);
        }

        DashboardAggregationCache::forgetYearlyLive();
        DashboardAggregationCache::forgetDaily();
    }
}
