<?php

namespace Ndeblauw\BlueAdmin\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Ndeblauw\BlueAdmin\RichText\PendingImages;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RichTextImageController extends Controller
{
    public function store(Request $request, PendingImages $pendingImages): JsonResponse
    {
        $request->validate(['file' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:'.intdiv($pendingImages->maximumBytes(), 1024)]]);

        $uuid = $pendingImages->store($request->file('file'));

        return response()->json(['uuid' => $uuid, 'url' => route('rich-text-images.show', $uuid)], 201);
    }

    /** Shows an image in the editor until saving the record moves it to the media library. */
    public function show(string $uuid, PendingImages $pendingImages): StreamedResponse
    {
        $path = $pendingImages->path($uuid);

        abort_if($path === null, 404);

        return $pendingImages->disk()->response($path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }
}
