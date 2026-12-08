<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ImageUploader;
use Illuminate\Http\Request;

/** Téléversement d'images depuis l'éditeur d'articles. */
class MediaController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate(['file' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:8192'], [], ['file' => 'image']);
        $img = ImageUploader::store($request->file('file'), 'articles', 1400);
        return response()->json(['url' => '/' . $img['path'], 'path' => $img['path']]);
    }
}
