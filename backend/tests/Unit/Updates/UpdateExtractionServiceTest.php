<?php

namespace Tests\Unit\Updates;

use App\Services\Updates\UpdateExtractionService;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class UpdateExtractionServiceTest extends TestCase
{
    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = storage_path('framework/testing/update-extraction-'.uniqid());
        File::ensureDirectoryExists($this->workDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDir);

        parent::tearDown();
    }

    private function buildZip(string $name, array $entries): string
    {
        $path = "{$this->workDir}/{$name}.zip";
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);

        foreach ($entries as $entryName => $contents) {
            $zip->addFromString($entryName, $contents);
        }

        $zip->close();

        return $path;
    }

    public function test_a_well_formed_archive_extracts_normally(): void
    {
        $zip = $this->buildZip('safe', [
            'app/Foo.php' => '<?php // safe',
            'composer.json' => '{}',
        ]);
        $destination = "{$this->workDir}/extracted-safe";

        app(UpdateExtractionService::class)->extract($zip, $destination);

        $this->assertFileExists("{$destination}/app/Foo.php");
        $this->assertFileExists("{$destination}/composer.json");
    }

    public function test_a_parent_traversal_entry_is_rejected_and_nothing_is_written_outside_the_destination(): void
    {
        $zip = $this->buildZip('traversal', [
            'app/Safe.php' => 'safe',
            '../../etc/passwd' => 'malicious payload',
        ]);
        $destination = "{$this->workDir}/extracted-traversal";

        $outsidePath = realpath($this->workDir).'/../../etc/passwd';

        try {
            app(UpdateExtractionService::class)->extract($zip, $destination);
            $this->fail('Expected extraction to be rejected for a parent-traversal entry.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('unsafe path', $e->getMessage());
        }

        // The real invariant: no file was written outside the
        // destination directory, not just that an exception was thrown.
        $this->assertFileDoesNotExist($outsidePath);
    }

    public function test_an_absolute_path_entry_is_rejected(): void
    {
        $zip = $this->buildZip('absolute', [
            '/etc/passwd' => 'malicious payload',
        ]);
        $destination = "{$this->workDir}/extracted-absolute";

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/unsafe path/');

        app(UpdateExtractionService::class)->extract($zip, $destination);
    }

    public function test_one_unsafe_entry_aborts_the_whole_extraction_even_if_other_entries_are_safe(): void
    {
        $zip = $this->buildZip('mixed', [
            'app/Safe.php' => 'safe',
            'config/Also/Safe.php' => 'also safe',
            '../escape.php' => 'malicious',
        ]);
        $destination = "{$this->workDir}/extracted-mixed";

        try {
            app(UpdateExtractionService::class)->extract($zip, $destination);
        } catch (RuntimeException) {
            // expected
        }

        // Nothing from this archive should have been written at all --
        // not even the entries that were individually safe.
        $this->assertFileDoesNotExist("{$destination}/app/Safe.php");
    }
}
