<?php

namespace Ndeblauw\BlueAdmin\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TinymceImageUploadController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate(['file' => ['required', 'image']]);

        $path = $request->file('file')->store('tinymce_uploads', 'public');

        return response()->json(['location'=>"/storage/$path"]);
    }
}
