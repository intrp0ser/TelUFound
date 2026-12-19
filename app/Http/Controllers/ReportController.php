<?php

/** TelUFound - Community report submission endpoint. */

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request, Item $item): RedirectResponse
    {
        $viewer = $request->user();

        abort_if($item->user_id === $viewer->id, 422, __('Anda tidak dapat melaporkan barang milik Anda sendiri.'));

        if ($item->is_hidden && ! ($viewer->isAdmin() && $viewer->is_active)) {
            abort(404);
        }

        $item->reports()->updateOrCreate(
            ['reporter_id' => $viewer->id],
            [
                ...$request->validated(),
                'status' => 'terbuka',
                'handled_by' => null,
                'resolution_note' => null,
            ],
        );

        return back()->with('success', __('Laporan penyalahgunaan telah diteruskan ke administrator.'));
    }
}
