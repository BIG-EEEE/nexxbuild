<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The last real update-check result KMD-Platform gave this installation
 * (M18 §D) -- same self-creating-singleton convention as LicenseState.
 *
 * @property int $id
 * @property string|null $latest_available_version
 * @property bool $update_available
 * @property string|null $changelog
 * @property Carbon|null $last_checked_at
 * @property string|null $last_check_outcome
 * @property string|null $last_error_message
 */
#[Fillable([
    'latest_available_version', 'update_available', 'changelog',
    'last_checked_at', 'last_check_outcome', 'last_error_message',
])]
class UpdateCheckState extends Model
{
    protected function casts(): array
    {
        return [
            'update_available' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([]);
    }
}
