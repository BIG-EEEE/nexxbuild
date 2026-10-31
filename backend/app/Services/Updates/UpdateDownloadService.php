<?php

namespace App\Services\Updates;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Downloads exactly one thing: the signed URL a real KMD-Platform
 * `/update/check` response just returned (M18 §D). This is the hard
 * security boundary the spec calls out explicitly -- there is no code
 * path anywhere in this application that lets a request parameter,
 * query string, or any other user-controlled input reach this method.
 * Callers must always pass the URL straight from an UpdateApiResult.
 */
class UpdateDownloadService
{
    public function download(string $signedUrl): string
    {
        $destination = storage_path('app/update-tmp/'.uniqid('release_', true).'.zip');
        File::ensureDirectoryExists(dirname($destination));

        try {
            $response = Http::timeout(120)->sink($destination)->get($signedUrl);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not reach the update server to download the release.', previous: $e);
        } catch (Throwable $e) {
            throw new RuntimeException('The release download failed unexpectedly.', previous: $e);
        }

        if (! $response->successful()) {
            @unlink($destination);

            throw new RuntimeException("The update server rejected the download request ({$response->status()}).");
        }

        if (! File::exists($destination) || File::size($destination) === 0) {
            throw new RuntimeException('The downloaded release package is empty or missing.');
        }

        return $destination;
    }
}
