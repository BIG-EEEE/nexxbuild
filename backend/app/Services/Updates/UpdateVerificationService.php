<?php

namespace App\Services\Updates;

/**
 * Timing-safe checksum verification (M18 §D) -- hash_equals(), matching
 * KMD-Platform's own ChecksumService::matches() convention exactly, never
 * a plain === string comparison.
 */
class UpdateVerificationService
{
    public function verify(string $filePath, ?string $expectedSha256): bool
    {
        if ($expectedSha256 === null || $expectedSha256 === '') {
            return false;
        }

        $actual = hash_file('sha256', $filePath);

        if ($actual === false) {
            return false;
        }

        return hash_equals($expectedSha256, $actual);
    }
}
