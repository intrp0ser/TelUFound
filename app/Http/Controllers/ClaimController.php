<?php

/** TelUFound - Claim submission, decision, and withdrawal endpoints. */

namespace App\Http\Controllers;

use App\Http\Requests\DecideClaimRequest;
use App\Http\Requests\CancelClaimRequest;
use App\Http\Requests\StoreClaimRequest;
use App\Models\Claim;
use App\Models\Item;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;

class ClaimController extends Controller
{
    public function store(StoreClaimRequest $request, Item $item, ClaimService $claims): RedirectResponse
    {
        $this->authorize('submitClaim', $item);
        $claims->submit($item, $request->user(), $request->validated('evidence'));

        return redirect()->route('dashboard')->with('success', 'Klaim dikirim kepada penemu untuk ditinjau.');
    }

    public function decide(DecideClaimRequest $request, Claim $claim, ClaimService $claims): RedirectResponse
    {
        $this->authorize('decide', $claim);
        $claims->decide($claim, $request->user(), $request->boolean('accepted'), $request->validated('note'));

        return redirect()->route('dashboard')->with('success', 'Keputusan klaim berhasil disimpan.');
    }

    public function destroy(CancelClaimRequest $request, Claim $claim, ClaimService $claims): RedirectResponse
    {
        $this->authorize('cancel', $claim);
        $claims->cancel($claim);

        return redirect()->route('dashboard')->with('success', 'Klaim dibatalkan.');
    }
}
