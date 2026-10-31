<?php

namespace App\Console\Commands;

use App\Support\Import\NexxBuildContentImporter;
use Illuminate\Console\Command;

/**
 * Imports the verified NexxBuild content (exported from the frontend by
 * frontend/scripts/export-content.mjs). Projects are held back unless --approve-projects records
 * the owner's publication permission.
 */
class ImportNexxBuildContent extends Command
{
    protected $signature = 'nexxbuild:import-content
        {--file= : JSON exported by frontend/scripts/export-content.mjs (default: database/seeders/data/nexxbuild-content.json)}
        {--frontend-public= : Path to frontend/public, to check that every referenced image exists}
        {--approve-projects= : Record this note as the publication permission and publish the projects}';

    protected $description = 'Import the verified NexxBuild services, projects, technologies, navigation and site details';

    public function handle(): int
    {
        $file = $this->option('file') ?: database_path('seeders/data/nexxbuild-content.json');
        $note = $this->option('approve-projects');

        $report = NexxBuildContentImporter::fromFile($file, $this->option('frontend-public') ?: null)
            ->import($note !== null && $note !== '' ? (string) $note : null);

        foreach ($report['counts'] as $what => $n) {
            $this->line(sprintf('  %-28s %d', $what, $n));
        }
        foreach ($report['warnings'] as $warning) {
            $this->warn('  ! '.$warning);
        }

        return self::SUCCESS;
    }
}
