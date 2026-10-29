<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Super-Admin overrides for previously env-only operational tuning values.
 * No secrets here — nothing on this model is ever `#[Hidden]`, it's all
 * safe to return to the frontend as-is. See AppServiceProvider's
 * applyPlatformOperationsSettings() for how a non-null column here
 * overrides its config() counterpart at boot.
 */
#[Fillable(['update_check_interval_hours', 'license_validation_interval_hours', 'media_max_upload_kb'])]
class PlatformOperationsSetting extends Model
{
    protected function casts(): array
    {
        return [
            'update_check_interval_hours' => 'integer',
            'license_validation_interval_hours' => 'integer',
            'media_max_upload_kb' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate();
    }
}
