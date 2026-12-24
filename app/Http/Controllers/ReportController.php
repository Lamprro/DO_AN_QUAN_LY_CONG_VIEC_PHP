<?php

namespace App\Http\Controllers;

use App\Authorization\ReportAccess;
use App\Http\Requests\ReportRequest;
use App\Models\ReportSnapshot;
use App\Models\Workspace;
use App\Services\Report\ReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function __construct(private ReportService $service) {}

    public function dashboard(ReportRequest $request, Workspace $workspace)
    {
        return view('reports.dashboard', $this->service->dashboard($request->user(), $workspace, $request->validated()));
    }

    public function index(Request $request, Workspace $workspace, ReportAccess $access)
    {
        $filters = $request->validate([
            'project_id' => ['nullable', 'uuid'],
            'created_from' => ['nullable', 'date_format:Y-m-d'],
            'created_to' => ['nullable', 'date_format:Y-m-d', 'after:created_from'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['nullable', Rule::in([10, 50, 100, 500])],
        ]);
        $snapshots = $this->service->snapshots($request->user(), $workspace, $filters, $request->url(), $request->query());

        return view('reports.index', compact('workspace', 'snapshots', 'filters') + ['projects' => $access->projects($request->user(), $workspace)]);
    }

    public function store(ReportRequest $request, Workspace $workspace)
    {
        $snapshot = $this->service->snapshot($request->user(), $workspace, $request->validated());

        return to_route('workspaces.reports.show', [$workspace, $snapshot])->with('success', 'Đã lưu bản báo cáo cố định.');
    }

    public function show(Workspace $workspace, ReportSnapshot $snapshot)
    {
        $this->bound($workspace, $snapshot);

        return view('reports.show', compact('workspace', 'snapshot') + ['metrics' => $snapshot->metrics_json]);
    }

    public function print(Workspace $workspace, ReportSnapshot $snapshot)
    {
        $this->bound($workspace, $snapshot);

        return view('reports.print', compact('workspace', 'snapshot') + ['metrics' => $snapshot->metrics_json]);
    }

    public function export(Workspace $workspace, ReportSnapshot $snapshot)
    {
        $this->bound($workspace, $snapshot);
        $rows = $this->service->csvRows($snapshot->metrics_json);

        return response()->streamDownload(function () use ($rows) {
            $file = fopen('php://output', 'w');
            fwrite($file, '﻿');
            foreach ($rows as $values) {
                // Neutralise spreadsheet formulas in user-controlled cells.
                fputcsv($file, array_map(fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value, $values), ',', '"', '');
            }
            fclose($file);
        }, 'report-'.$snapshot->id.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function bound(Workspace $workspace, ReportSnapshot $snapshot): void
    {
        abort_unless($snapshot->workspace_id === $workspace->id, 404);
        $this->authorize('view', $snapshot);
    }
}
