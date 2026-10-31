<?php

namespace App\Services\Updates;

use RuntimeException;
use ZipArchive;

/**
 * Extracts a downloaded release package into an isolated temp directory
 * -- never directly over the live application (M18 §D). The archive is
 * untrusted until this point (only its checksum has been verified, which
 * proves integrity, not that its *contents* are safe to write blindly),
 * so every entry is validated before anything is written to disk:
 *
 * 1. Reject any entry name starting with `/` (absolute path) or
 *    containing `..` (parent traversal) -- a fast, cheap pre-check.
 * 2. Resolve the entry's real destination path and confirm it still
 *    falls inside the destination directory -- the actual boundary
 *    check, since (1) alone can't catch every traversal encoding.
 *
 * One bad entry aborts the *entire* extraction; nothing partial is ever
 * left behind for the caller to accidentally apply.
 */
class UpdateExtractionService
{
    public function extract(string $archivePath, string $destination): void
    {
        $zip = new ZipArchive;

        if ($zip->open($archivePath) !== true) {
            throw new RuntimeException('The release package could not be opened as a valid archive.');
        }

        if (! is_dir($destination) && ! mkdir($destination, 0755, true) && ! is_dir($destination)) {
            $zip->close();

            throw new RuntimeException('Could not create the extraction directory.');
        }

        $realDestination = realpath($destination);

        if ($realDestination === false) {
            $zip->close();

            throw new RuntimeException('Could not resolve the extraction directory.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);

                if ($entry === false) {
                    continue;
                }

                $this->assertSafeEntry($entry, $realDestination, $destination);
            }

            // Every entry passed the boundary check above before any of
            // them are actually written -- extractTo() itself is only
            // reached once the whole archive is known-safe.
            if (! $zip->extractTo($destination)) {
                throw new RuntimeException('The release package could not be extracted.');
            }
        } finally {
            $zip->close();
        }
    }

    private function assertSafeEntry(string $entry, string $realDestination, string $destination): void
    {
        if (str_starts_with($entry, '/') || str_contains($entry, '..')) {
            throw new RuntimeException("The release package contains an unsafe path and was rejected: {$entry}");
        }

        $target = $destination.DIRECTORY_SEPARATOR.$entry;
        $targetDir = str_ends_with($entry, '/') ? rtrim($target, '/') : dirname($target);

        // The entry's own directory may not exist on disk yet (nothing
        // has been extracted) -- resolve against the deepest ancestor
        // that does exist, which is always at least $destination itself.
        $probe = $targetDir;

        while (! is_dir($probe)) {
            $parent = dirname($probe);

            if ($parent === $probe) {
                break;
            }

            $probe = $parent;
        }

        $resolvedProbe = realpath($probe);

        // A plain str_starts_with($resolvedProbe, $realDestination) would
        // wrongly accept a sibling directory that merely shares a string
        // prefix (e.g. "/var/www/app-evil" against "/var/www/app") -- the
        // trailing separator on the boundary check is what actually
        // proves containment, not just prefix similarity.
        $isContained = $resolvedProbe === $realDestination
            || str_starts_with($resolvedProbe, $realDestination.DIRECTORY_SEPARATOR);

        if ($resolvedProbe === false || ! $isContained) {
            throw new RuntimeException("The release package contains an unsafe path and was rejected: {$entry}");
        }
    }
}
