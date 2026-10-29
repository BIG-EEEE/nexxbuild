<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Maximum upload size (application-level)
    |--------------------------------------------------------------------------
    |
    | Independent of whatever the server's upload_max_filesize/post_max_size
    | happen to allow — a shared host may permit gigabyte uploads, but the
    | Media Library is deliberately capped far below that; it is not a
    | general-purpose file dropbox. StoreMediaRequest reads this value
    | directly rather than hardcoding it, and the capability endpoint
    | reports min(this, the server's actual effective limit) so the
    | frontend never promises more than either layer can deliver.
    |
    */
    'max_upload_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 51200), // 50 MB

    /*
    |--------------------------------------------------------------------------
    | Safe pixel ceiling for image processing
    |--------------------------------------------------------------------------
    |
    | Decoding a WxH image into GD's raw bitmap costs roughly width * height
    | * 4 bytes, entirely separate from the compressed file size on disk — a
    | small but enormous-dimension PNG can still exhaust memory_limit. Images
    | above this pixel count are still stored as the original (never
    | rejected purely for being large) but are skipped for thumbnail
    | generation rather than risking a fatal error.
    |
    */
    'max_safe_pixels' => (int) env('MEDIA_MAX_SAFE_PIXELS', 40_000_000), // ~40MP, e.g. 8000x5000

    /*
    |--------------------------------------------------------------------------
    | Synchronous processing budget
    |--------------------------------------------------------------------------
    |
    | Images whose estimated decoded bitmap size stays under this many bytes
    | are thumbnailed synchronously, in the same request as the upload —
    | fast enough not to matter. Anything above it is instead queued via
    | the app's existing `database` queue connection so the upload response
    | itself stays fast; on a host with no queue worker running, the
    | thumbnail simply never appears and every consumer falls back to the
    | original, so this is a soft degradation, never a hard dependency.
    |
    */
    'sync_processing_byte_budget' => (int) env('MEDIA_SYNC_BYTE_BUDGET', 12_000_000), // ~12MB decoded bitmap

    /*
    |--------------------------------------------------------------------------
    | Thumbnail dimensions
    |--------------------------------------------------------------------------
    */
    'thumbnail_max_dimension' => (int) env('MEDIA_THUMBNAIL_MAX_DIMENSION', 480),

    /*
    |--------------------------------------------------------------------------
    | Responsive variant sizes (WebP/AVIF optimization pipeline)
    |--------------------------------------------------------------------------
    |
    | Additive to the thumbnail system above, not a replacement — thumbnail_path
    | keeps working exactly as before. Each entry is a named size's max longest
    | dimension in pixels; ImageProcessingService::generateVariants() never
    | upscales, so a source smaller than a given size just produces a variant at
    | its own size instead of being skipped.
    |
    */
    'variant_max_dimensions' => [
        'thumb' => 200,
        'small' => 480,
        'medium' => 960,
        'large' => 1600,
    ],

];
