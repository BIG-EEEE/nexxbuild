<?php

namespace App\Services\Search;

use App\Contracts\Search\PortalSearchProvider;

/**
 * The single place every portal-searchable resource type registers itself
 * (bound in App\Providers\SearchServiceProvider) — PortalSearchService has
 * no hardcoded per-type knowledge of its own, it only ever iterates this
 * list. Adding a new searchable resource means adding one provider class
 * and one line in the service provider, never touching the search service.
 */
class PortalSearchProviderRegistry
{
    /**
     * @param  array<int, PortalSearchProvider>  $providers
     */
    public function __construct(private readonly array $providers) {}

    /**
     * @return array<int, PortalSearchProvider>
     */
    public function all(): array
    {
        return $this->providers;
    }
}
