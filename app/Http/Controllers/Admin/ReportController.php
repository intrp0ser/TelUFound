<?php

/** TelUFound - Administrator handling for community moderation reports. */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminModerationRequest;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status');
        $allowed = ['terbuka', 'ditangani', 'selesai'];

        $reports = Report::query()
            ->with(['reporter', 'item', 'handler'])
            ->when(in_array($status, $allowed, true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports', [
            'reports' => $reports,
            'status' => in_array($status, $allowed, true) ? $status : '',
            'counts' => [
                'terbuka' => Report::query()->where('status', 'terbuka')->count(),
                'ditangani' => Report::query()->where('status', 'ditangani')->count(),
                'selesai' => Report::query()->where('status', 'selesai')->count(),
                'total' => Report::query()->count(),
            ],
        ]);
    }

    public function update(AdminModerationRequest $request, Report $report): RedirectResponse
    {
        $report->update([
            'status' => $request->validated('status'),
            'resolution_note' => $request->validated('note'),
            'handled_by' => $request->user()->id,
        ]);

        return back()->with('success', __('Laporan moderasi berhasil ditangani.'));
    }
}
