<?php

namespace Ndeblauw\BlueAdmin\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Number;
use Ndeblauw\BlueAdmin\Uploads\PendingFiles;

class FilepondController extends Controller
{
    public function __construct(private PendingFiles $pendingFiles) {}

    /** Returns the value that the form posts for this file. */
    public function upload(Request $request): Response
    {
        $file = Arr::first(Arr::flatten($request->allFiles()));

        if (! $file instanceof UploadedFile) {
            return $this->text(__('Choose a file.'), 422);
        }

        if (! $file->isValid() || $file->getSize() > $this->pendingFiles->maximumBytes()) {
            return $this->text(__('The file could not be uploaded. The maximum size is :size.', ['size' => Number::fileSize($this->pendingFiles->maximumBytes())]), 422);
        }

        return $this->text($this->pendingFiles->store($file));
    }

    public function delete(Request $request): Response
    {
        $this->pendingFiles->forget($request->getContent());

        return $this->text('');
    }

    private function text(string $text, int $status = 200): Response
    {
        return response($text, $status, ['Content-Type' => 'text/plain']);
    }
}
