<?php

namespace Tests\Unit\Updates;

use App\Services\Updates\UpdateVerificationService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class UpdateVerificationServiceTest extends TestCase
{
    private string $fixturePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixturePath = storage_path('framework/testing/update-verification-fixture.bin');
        File::put($this->fixturePath, 'real release package contents');
    }

    protected function tearDown(): void
    {
        @unlink($this->fixturePath);

        parent::tearDown();
    }

    public function test_a_correct_checksum_passes(): void
    {
        $expected = hash_file('sha256', $this->fixturePath);

        $this->assertTrue(app(UpdateVerificationService::class)->verify($this->fixturePath, $expected));
    }

    public function test_a_tampered_file_fails_verification(): void
    {
        $expected = hash_file('sha256', $this->fixturePath);

        File::put($this->fixturePath, 'a maliciously modified payload');

        $this->assertFalse(app(UpdateVerificationService::class)->verify($this->fixturePath, $expected));
    }

    public function test_a_missing_expected_checksum_never_passes(): void
    {
        $this->assertFalse(app(UpdateVerificationService::class)->verify($this->fixturePath, null));
        $this->assertFalse(app(UpdateVerificationService::class)->verify($this->fixturePath, ''));
    }
}
