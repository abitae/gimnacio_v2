<?php

namespace App\Domains\Analytics\Http\Controllers;

use App\Domains\Analytics\AnalyticsGate;
use App\Domains\Analytics\Exports\SalesExport;
use App\Domains\Analytics\Support\ReportCatalog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsReportController extends Controller
{
    public function hub(Request $request): Response
    {
        $this->authorize('viewAny', AnalyticsGate::class);

        $user = $request->user();

        $reports = collect(ReportCatalog::definitions())
            ->filter(fn (array $def, string $key) => $user?->can('reporte.ver')
                && $user->can($def['permission']))
            ->map(fn (array $def, string $key) => [
                'key' => $key,
                'title' => $def['title'],
                'href' => route('analytics.reports.show', $key),
            ])
            ->values()
            ->all();

        return Inertia::render('Analytics/Hub', [
            'reports' => $reports,
        ]);
    }

    public function show(Request $request, string $report): Response
    {
        $this->ensureReportAccess($report);

        $definition = ReportCatalog::find($report);
        $filters = $this->filtersFromRequest($request);
        $data = app($definition['service'])->report($filters);

        return Inertia::render($definition['component'], [
            'reportKey' => $report,
            'title' => $definition['title'],
            'summary' => $data['summary'],
            'rows' => $data['rows'],
            'columns' => $definition['columns'],
            'filters' => $filters,
            'exportUrl' => route('analytics.reports.export', $report).'?'.http_build_query(array_filter($filters)),
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        $this->ensureReportAccess($report);

        $filters = $this->filtersFromRequest($request);

        return match ($report) {
            'sales' => app(SalesExport::class)->download($filters),
            default => abort(404, 'Export no disponible para este reporte.'),
        };
    }

    /**
     * @return array{sucursal_id: int, from: string|null, to: string|null}
     */
    private function filtersFromRequest(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return [
            'sucursal_id' => (int) session('sucursal_id'),
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
        ];
    }

    private function ensureReportAccess(string $report): void
    {
        $this->authorize('viewAny', AnalyticsGate::class);
        abort_unless(auth()->user()?->can(ReportCatalog::permissionFor($report)), 403);
    }
}
