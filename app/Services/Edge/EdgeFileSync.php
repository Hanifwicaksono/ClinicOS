<?php

namespace App\Services\Edge;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Edge side of medical record photos. A photo taken on this PC is uploaded after its row reached the cloud;
 * a photo taken elsewhere is fetched from the cloud the first time someone opens it here.
 */
class EdgeFileSync
{
    public const PATH_PATTERN = '#^medical-records/[0-9]+/[A-Za-z0-9]+\.(jpe?g|png|webp)$#';

    public function __construct(private EdgeCloudClient $cloud) {}

    /** Remember a photo for upload; called inside the transaction that stores it, so a rollback drops it too. */
    public static function queueUpload(string $path): void
    {
        if (config('edge.enabled')) {
            DB::table('edge_file_uploads')->insertOrIgnore(['path' => $path, 'created_at' => now()]);
        }
    }

    /**
     * @return int photos the cloud accepted
     */
    public function uploadPending(): int
    {
        $uploaded = 0;

        foreach (DB::table('edge_file_uploads')->orderBy('id')->limit(20)->get() as $upload) {
            $content = Storage::disk('local')->get($upload->path);

            if ($content === null) {
                // Removed before it travelled (a draft photo deleted again); nothing left to send.
                DB::table('edge_file_uploads')->where('id', $upload->id)->delete();

                continue;
            }

            try {
                $response = $this->cloud->post('/edge-sync/files/upload', ['path' => $upload->path, 'content' => base64_encode($content)]);
            } catch (ConnectionException) {
                break;
            }

            // A 409 means the cloud has not received the row naming this photo yet; it is tried again next run.
            if ($response->successful()) {
                DB::table('edge_file_uploads')->where('id', $upload->id)->delete();
                $uploaded++;
            }
        }

        return $uploaded;
    }

    /** Fetch a photo this PC lacks; false when the cloud is out of reach or does not have it either. */
    public function fetch(string $path): bool
    {
        if (! config('edge.enabled') || ! preg_match(self::PATH_PATTERN, $path)) {
            return false;
        }

        try {
            $response = $this->cloud->post('/edge-sync/files/download', ['path' => $path]);
        } catch (ConnectionException) {
            return false;
        }

        $content = $response->successful() ? base64_decode((string) $response->json('content'), true) : false;

        return $content !== false && Storage::disk('local')->put($path, $content);
    }
}
