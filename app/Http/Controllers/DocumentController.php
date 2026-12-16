<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function show(Document $document): StreamedResponse
    {
        Gate::authorize('download', $document);

        $disk = Storage::disk('local');

        if (! $disk->exists($document->path)) {
            abort(404, 'Berkas dokumen tidak ditemukan.');
        }

        return $disk->download($document->path, $document->original_name);
    }
}
