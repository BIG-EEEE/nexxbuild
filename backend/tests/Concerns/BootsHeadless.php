<?php

namespace Tests\Concerns;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;

/**
 * Boots the application in NexxBuild's headless mode (config/cms.php) for a test class.
 *
 * The route file is chosen while the application boots, so the mode has to be set before that. It is
 * set in the configuration right after the configuration loads, not through an environment variable:
 * an environment variable is overridden by a `.env` that defines CMS_HEADLESS (every real install
 * has one) and can leak into later tests if a test fails early. This cannot do either.
 */
trait BootsHeadless
{
    public function createApplication()
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';

        $this->traitsUsedByTest = class_uses_recursive(static::class);

        $app->afterBootstrapping(
            LoadConfiguration::class,
            static fn ($app) => $app['config']->set('cms.headless', true),
        );

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
