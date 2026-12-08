<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\StoreReportRequest;
use App\Services\SafetyService;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function __construct(private readonly SafetyService $safetyService) {}

    public function store(StoreReportRequest $request): RedirectResponse
    {
        $this->safetyService->submitReport(
            $request->user(),
            $request->validated('reportable_type'),
            (int) $request->validated('reportable_id'),
            $request->validated('reason'),
            $request->validated('details')
        );

        return back()->with('status', 'Thank you. Your report has been submitted for review.');
    }
}
