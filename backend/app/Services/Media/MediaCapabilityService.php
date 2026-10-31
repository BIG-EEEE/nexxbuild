<?php

namespace App\Services\Media;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Reports what THIS server can actually do for uploads — never a
 * configuration override, purely diagnostic. Every number here is read
 * live via ini_get()/extension_loaded(), not assumed from a config file,
 * because on Hostinger (and shared hosting generally) these values are
 * controlled by the hosting provider and can differ from any local
 * expectation. See MediaController::SAFE_EXTENSIONS for the authoritative
 * list of types actually accepted — this service reports capability, not
 * policy.
 */
class MediaCapabilityService
{
    /**
     * @return array<string, mixed>
     */
    public function report(): array
    {
        $serverUploadMaxBytes = $this->parseIniBytes(ini_get('upload_max_filesize'));
        $serverPostMaxBytes = $this->parseIniBytes(ini_get('post_max_size'));
        $appMaxBytes = config('media.max_upload_kb') * 1024;

        // The binding constraint is whichever of the three is smallest —
        // the app's own policy limit, or either server-side ceiling.
        $effectiveMaxBytes = min(array_filter([$serverUploadMaxBytes, $serverPostMaxBytes, $appMaxBytes], fn ($v) => $v > 0));

        return [
            'upload' => [
                'effective_max_file_bytes' => $effectiveMaxBytes,
                'effective_max_file_label' => $this->formatBytes($effectiveMaxBytes),
                'server_upload_max_filesize' => ini_get('upload_max_filesize'),
                'server_post_max_size' => ini_get('post_max_size'),
                'app_policy_max_kb' => config('media.max_upload_kb'),
                'max_files_per_request' => (int) ini_get('max_file_uploads'),
                'php_memory_limit' => ini_get('memory_limit'),
                'php_max_execution_time' => (int) ini_get('max_execution_time'),
                'limited_by' => $this->limitedBy($serverUploadMaxBytes, $serverPostMaxBytes, $appMaxBytes),
            ],
            'image_processing' => [
                'gd_available' => extension_loaded('gd'),
                'imagick_available' => extension_loaded('imagick'),
                'exif_available' => extension_loaded('exif'),
                'fileinfo_available' => extension_loaded('fileinfo'),
                'supported_formats' => $this->supportedFormats(),
                'max_safe_megapixels' => round(config('media.max_safe_pixels') / 1_000_000, 1),
            ],
            'storage' => [
                'disk' => 'public',
                'writable' => $this->diskWritable(),
                'public_link_exists' => $this->publicLinkExists(),
                'available_bytes' => $this->availableBytes(),
                'available_label' => $this->availableBytes() !== null ? $this->formatBytes($this->availableBytes()) : null,
            ],
        ];
    }

    private function limitedBy(int $serverUpload, int $serverPost, int $appPolicy): string
    {
        $min = min($serverUpload, $serverPost, $appPolicy);

        if ($min === $appPolicy) {
            return 'application';
        }

        return 'Controlled by hosting provider.';
    }

    /**
     * @return array<int, string>
     */
    private function supportedFormats(): array
    {
        $formats = ['JPEG', 'PNG', 'WebP', 'SVG', 'PDF'];

        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            // Files can still be stored (validation doesn't depend on
            // GD/Imagick), but no thumbnail will ever be generated.
            return $formats;
        }

        return $formats;
    }

    private function diskWritable(): bool
    {
        try {
            $disk = Storage::disk('public');
            $probe = '.media-capability-probe';
            $disk->put($probe, '1');
            $ok = $disk->exists($probe);
            $disk->delete($probe);

            return $ok;
        } catch (Throwable) {
            return false;
        }
    }

    private function publicLinkExists(): bool
    {
        return is_link(public_path('storage')) || is_dir(public_path('storage'));
    }

    private function availableBytes(): ?int
    {
        try {
            $bytes = @disk_free_space(storage_path('app/public'));

            return $bytes === false ? null : (int) $bytes;
        } catch (Throwable) {
            return null;
        }
    }

    private function parseIniBytes(string|false $value): int
    {
        if (! $value) {
            return 0;
        }

        $value = trim($value);
        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => (int) $value,
        };
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024 * 1024) {
            return round($bytes / (1024 * 1024 * 1024), 1).' GB';
        }

        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024)).' MB';
        }

        return round($bytes / 1024).' KB';
    }
}
