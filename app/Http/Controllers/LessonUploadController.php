<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Receives a lesson video in small pieces, so large files work whatever PHP's
 * upload limit is. The finished file is attached by sending its upload id to
 * the lesson add/update endpoint.
 */
class LessonUploadController extends Controller
{
    public const VIDEO_TYPES = ['video/mp4', 'video/x-m4v', 'video/webm', 'video/quicktime', 'video/x-matroska'];

    public static function partPath(int $userId, string $uploadId): string
    {
        return storage_path("app/uploads/{$userId}-{$uploadId}.part");
    }

    public function store(Request $request)
    {
        $maxBytes = (int) config('courses.video_max_size_kb') * 1024;

        $request->validate([
            'upload_id' => 'required|uuid',
            'offset' => 'required|integer|min:0',
            'total' => 'required|integer|min:1|max:'.$maxBytes,
            'chunk' => 'required|file|max:10240',
        ], [
            'total.max' => 'The video is too large. Maximum size is '.round($maxBytes / 1048576).' MB.',
        ]);

        $path = self::partPath($request->user()->id, $request->upload_id);
        $offset = (int) $request->offset;
        $chunk = $request->file('chunk');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        if ($offset === 0) {
            $this->removeAbandonedUploads();
        }

        clearstatcache(true, $path);
        $received = is_file($path) ? filesize($path) : 0;

        if ($offset > $received || $offset + $chunk->getSize() > (int) $request->total) {
            return response()->json(['status' => false, 'message' => 'Upload got out of order. Please try again.', 'data' => []], 409);
        }

        // "c" keeps existing bytes; truncating makes a retried piece safe
        $target = fopen($path, 'c');
        ftruncate($target, $offset);
        fseek($target, $offset);
        $source = fopen($chunk->getPathname(), 'rb');
        $written = stream_copy_to_stream($source, $target);
        fclose($source);
        fclose($target);

        if ($written !== $chunk->getSize()) {
            return response()->json(['status' => false, 'message' => 'Could not save the upload. Check the free disk space.', 'data' => []], 500);
        }

        return $this->success('Chunk received', ['received' => $offset + $written]);
    }

    private function removeAbandonedUploads(): void
    {
        foreach (glob(storage_path('app/uploads/*.part')) ?: [] as $file) {
            if (filemtime($file) < time() - 86400) {
                @unlink($file);
            }
        }
    }
}
