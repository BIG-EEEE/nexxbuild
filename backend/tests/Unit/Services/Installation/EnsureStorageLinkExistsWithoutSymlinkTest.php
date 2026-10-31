<?php

namespace App\Services\Installation {
    // Overrides the global function_exists()/exec() for unqualified calls
    // made from within this namespace only (PHP's namespace-fallback
    // rule) — lets these tests genuinely simulate a host with symlink()
    // disabled (and, in one case, exec() available as the fallback path),
    // rather than just documenting the assumption in a comment. Every
    // other function name still resolves to the real, global
    // implementation so nothing else in this class is affected.
    function function_exists(string $name): bool
    {
        if ($name === 'symlink') {
            return false;
        }

        if ($name === 'exec' && TestExecToggle::$execAvailable !== null) {
            return TestExecToggle::$execAvailable;
        }

        return \function_exists($name);
    }

    function exec(string $command): void
    {
        // Records the command rather than actually shelling out — real
        // symlink creation is an OS/host capability (e.g. blocked on
        // Windows dev machines without Developer Mode/admin, the same
        // pre-existing limitation behind this suite's other skipped
        // symlink tests), not something this unit test should depend on.
        // What's under test is that InstallationService takes the exec()
        // fallback and passes it the right command — not whether `ln`
        // itself succeeds on whichever machine runs the suite.
        TestExecToggle::$lastExecCommand = $command;
    }

    class TestExecToggle
    {
        public static ?bool $execAvailable = null;

        public static ?string $lastExecCommand = null;
    }
}

namespace Tests\Unit\Services\Installation {

    use App\Services\Installation\InstallationService;
    use App\Services\Installation\TestExecToggle;
    use Illuminate\Support\Facades\File;
    use Tests\TestCase;

    class EnsureStorageLinkExistsWithoutSymlinkTest extends TestCase
    {
        protected function tearDown(): void
        {
            TestExecToggle::$execAvailable = null;
            TestExecToggle::$lastExecCommand = null;

            parent::tearDown();
        }

        public function test_it_skips_cleanly_instead_of_crashing_when_neither_symlink_nor_exec_is_available(): void
        {
            // Real, confirmed production incident: symlink() disabled on
            // one Hostinger domain but not another, same account. PHP 8's
            // fatal error for a genuinely undefined function isn't a
            // warning — @-suppression around the call does nothing for
            // it, so the whole install crashed on the Database step
            // until this was guarded with a function_exists() check
            // before ever calling it.
            TestExecToggle::$execAvailable = false;

            $base = storage_path('framework/testing/disks/storage-link-no-symlink-fn');
            File::deleteDirectory($base);
            File::makeDirectory("{$base}/target", recursive: true);

            $link = "{$base}/public-storage";

            app(InstallationService::class)->ensureStorageLinkExists($link, "{$base}/target");

            $this->assertFalse(is_link($link));
            $this->assertFalse(file_exists($link));
            $this->assertNull(TestExecToggle::$lastExecCommand);

            File::deleteDirectory($base);
        }

        public function test_it_falls_back_to_a_shell_symlink_command_when_php_symlink_is_disabled_but_exec_is_not(): void
        {
            // The same disable_functions restriction that blocks
            // symlink()/link() on some hosts doesn't extend to exec() —
            // it targets specific PHP functions, not the shell binary a
            // subprocess runs — so a real `ln -s` via exec() still works
            // there, and gets a real (fast) symlink instead of falling
            // all the way back to serving every file through PHP.
            TestExecToggle::$execAvailable = true;

            $base = storage_path('framework/testing/disks/storage-link-exec-fallback');
            File::deleteDirectory($base);
            File::makeDirectory("{$base}/target", recursive: true);

            $link = "{$base}/public-storage";

            app(InstallationService::class)->ensureStorageLinkExists($link, "{$base}/target");

            $this->assertNotNull(TestExecToggle::$lastExecCommand);
            $this->assertStringStartsWith('ln -s ', TestExecToggle::$lastExecCommand);
            $this->assertStringContainsString('target', TestExecToggle::$lastExecCommand);
            $this->assertStringContainsString('public-storage', TestExecToggle::$lastExecCommand);

            File::deleteDirectory($base);
        }
    }
}
