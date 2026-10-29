<?php

namespace App\Providers;

use App\Services\Search\PortalSearchProviderRegistry;
use App\Services\Search\Providers\Portal\ClientSearchProvider;
use App\Services\Search\Providers\Portal\FaqSearchProvider;
use App\Services\Search\Providers\Portal\FormSearchProvider;
use App\Services\Search\Providers\Portal\FormSubmissionSearchProvider;
use App\Services\Search\Providers\Portal\InquirySearchProvider;
use App\Services\Search\Providers\Portal\MediaSearchProvider;
use App\Services\Search\Providers\Portal\OrderSearchProvider;
use App\Services\Search\Providers\Portal\PageSearchProvider;
use App\Services\Search\Providers\Portal\PostCategorySearchProvider;
use App\Services\Search\Providers\Portal\PostSearchProvider;
use App\Services\Search\Providers\Portal\PostTagSearchProvider;
use App\Services\Search\Providers\Portal\ProductCategorySearchProvider;
use App\Services\Search\Providers\Portal\ProductSearchProvider;
use App\Services\Search\Providers\Portal\ProjectFileSearchProvider;
use App\Services\Search\Providers\Portal\ProjectMessageSearchProvider;
use App\Services\Search\Providers\Portal\ProjectRequestSearchProvider;
use App\Services\Search\Providers\Portal\ProjectSearchProvider;
use App\Services\Search\Providers\Portal\QuickLinkSearchProvider;
use App\Services\Search\Providers\Portal\ServiceSearchProvider;
use App\Services\Search\Providers\Portal\TeamSearchProvider;
use App\Services\Search\Providers\Portal\TestimonialSearchProvider;
use Illuminate\Support\ServiceProvider;

/**
 * The single place every portal-searchable resource type is registered
 * (M18 follow-up "search registry"). Adding a new searchable resource means
 * writing one provider class implementing PortalSearchProvider and adding
 * one line to the array below — PortalSearchService and SearchController
 * never need to change.
 */
class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PortalSearchProviderRegistry::class, fn () => new PortalSearchProviderRegistry([
            new ProjectSearchProvider,
            new ProjectRequestSearchProvider,
            new OrderSearchProvider,
            new ProjectFileSearchProvider,
            new ProjectMessageSearchProvider,
            new ClientSearchProvider,
            new InquirySearchProvider,
            new ProductSearchProvider,
            new ProductCategorySearchProvider,
            new PostSearchProvider,
            new PostCategorySearchProvider,
            new PostTagSearchProvider,
            new PageSearchProvider,
            new FormSearchProvider,
            new FormSubmissionSearchProvider,
            new MediaSearchProvider,
            new TeamSearchProvider,
            new ServiceSearchProvider,
            new TestimonialSearchProvider,
            new FaqSearchProvider,
            new QuickLinkSearchProvider,
        ]));
    }
}
