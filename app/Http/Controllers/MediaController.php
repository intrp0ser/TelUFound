<?php

/** TelUFound - Authenticated delivery endpoint for unredacted private photos. */

namespace App\Http\Controllers;

use App\Models\ItemImage;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function original(ItemImage $image): Response
    {
        $image->load('item');
        $this->authorize('viewOriginal', $image->item);
        abort_unless(Storage::disk('local')->exists($image->private_path), 404);

        return response(Storage::disk('local')->get($image->private_path), 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline; filename="telufound-original.webp"',
        ]);
    }
}
