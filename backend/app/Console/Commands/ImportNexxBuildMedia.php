<?php

namespace App\Console\Commands;

use App\Support\Import\MediaImporter;
use Illuminate\Console\Command;

/**
 * Moves the website's images, logos and icons (frontend/public) into the admin media library and
 * points the content at them, so the admin owns every picture and the website only displays them.
 */
class ImportNexxBuildMedia extends Command
{
    protected $signature = 'nexxbuild:import-media
        {--source= : Path to frontend/public}';

    protected $description = 'Import the website images, logos and icons into the media library and relink the content';

    public function handle(): int
    {
        $source = (string) $this->option('source');
        if ($source === '') {
            $this->error('Pass --source=<path to frontend/public>.');

            return self::FAILURE;
        }

        $report = (new MediaImporter($source))->import();

        foreach ($report['counts'] as $what => $n) {
            $this->line(sprintf('  %-48s %d', $what, $n));
        }
        foreach ($report['warnings'] as $warning) {
            $this->warn('  ! '.$warning);
        }

        return self::SUCCESS;
    }
}
