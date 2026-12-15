<?php

/** TelUFound - Lets users manage the public social handles shown on reports. */

namespace App\Http\Controllers;

use App\Http\Requests\UpdateContactRequest;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function updateContact(UpdateContactRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('success', __('Kontak sosial berhasil diperbarui.'));
    }
}
