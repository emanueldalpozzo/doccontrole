<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\StoreReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    /**
     * Lista os relatórios, do mais recente para o mais antigo, paginados.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Report::class);

        $reports = Report::with(['instrument', 'creator'])->latest()->paginate(15);

        return ReportResource::collection($reports);
    }

    /**
     * Abre um novo relatório. Autorização e validação já rodaram no StoreReportRequest.
     */
    public function store(StoreReportRequest $request): ReportResource
    {
        $report = $request->user()->createdReports()->create($request->validated());

        return ReportResource::make($report->load(['instrument', 'creator']));
    }

    /**
     * Exibe um relatório.
     */
    public function show(Report $report): ReportResource
    {
        Gate::authorize('view', $report);

        return ReportResource::make($report->load(['instrument', 'creator']));
    }
}
