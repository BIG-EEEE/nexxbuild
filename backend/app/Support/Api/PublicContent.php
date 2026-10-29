<?php

namespace App\Support\Api;

use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;

/**
 * The single definition of "publicly visible". Every API query uses these scopes, so there is one
 * place to audit.
 *
 * Service: status = published.
 * Project: is_public AND published_at in the past AND permission recorded. The permission rule is
 *   NexxBuild's gate (decisions D-09, D-10, D-22): a finished project that nobody has approved for
 *   display is held back even when is_public is on.
 */
final class PublicContent
{
    /** @return Builder<Service> */
    public static function services(): Builder
    {
        return Service::query()->published();
    }

    /** @return Builder<Project> */
    public static function projects(): Builder
    {
        return Project::query()->public()->whereNotNull('permission_recorded_at');
    }
}
