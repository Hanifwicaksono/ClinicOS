<?php

namespace App\Http\Controllers\Edge;

use App\Http\Controllers\Controller;
use App\Models\EdgeNode;
use App\Services\Edge\EdgeFileSync;
use App\Services\Edge\SyncRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Endpoint cloud untuk foto rekam medis Edge Node (diamankan HMAC, bukan sesi). */
class EdgeSyncFileController extends Controller
{
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string', 'regex:'.EdgeFileSync::PATH_PATTERN],
            // Photos are at most 5 MB (SaveMedicalRecordRequest); base64 adds a third.
            'content' => ['required', 'string', 'max:7000000'],
        ]);
        $content = base64_decode($validated['content'], true);

        abort_if($content === false, 422, 'Isi foto tidak valid.');
        abort_unless($this->belongsToNode($request->attributes->get('edge_node'), $validated['path']), 409, 'Rekam medis foto ini belum ada di cloud.');

        Storage::disk('local')->put($validated['path'], $content);

        return response()->json(['stored' => true]);
    }

    public function download(Request $request): JsonResponse
    {
        $validated = $request->validate(['path' => ['required', 'string', 'regex:'.EdgeFileSync::PATH_PATTERN]]);
        $path = $validated['path'];

        abort_unless($this->belongsToNode($request->attributes->get('edge_node'), $path) && Storage::disk('local')->exists($path), 404);

        return response()->json(['content' => base64_encode(Storage::disk('local')->get($path))]);
    }

    /** A node may only move photos named by a medical record, or a revision of one, of its own clinic. */
    private function belongsToNode(EdgeNode $node, string $path): bool
    {
        $photo = [['path' => $path]];

        return SyncRegistry::scopeQuery('medical_records', $node->clinic_id)->whereJsonContains('photos', $photo)->exists()
            || SyncRegistry::scopeQuery('medical_record_revisions', $node->clinic_id)
                ->where(fn ($query) => $query->whereJsonContains('before_data->record->photos', $photo)->orWhereJsonContains('after_data->record->photos', $photo))
                ->exists();
    }
}
