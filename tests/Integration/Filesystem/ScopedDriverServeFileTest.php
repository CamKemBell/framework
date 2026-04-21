<?php

namespace Illuminate\Tests\Integration\Filesystem;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Orchestra\Testbench\TestCase;

class ScopedDriverServeFileTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('filesystems.disks.local.serve', true);
        $app['config']->set('filesystems.disks.scoped', [
            'driver' => 'scoped',
            'disk' => 'local',
            'prefix' => 'scoped-prefix',
        ]);
    }

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            Storage::disk('local')->put('scoped-prefix/scoped-serve-test.txt', 'Scoped Hello World');
        });

        $this->beforeApplicationDestroyed(function () {
            Storage::disk('local')->delete('scoped-prefix/scoped-serve-test.txt');
        });

        parent::setUp();
    }

    public function testScopedDiskProvidesTemporaryUrls()
    {
        $this->assertTrue(Storage::disk('scoped')->providesTemporaryUrls());
    }

    public function testScopedDiskCanGenerateTemporaryUrls()
    {
        $url = Storage::disk('scoped')->temporaryUrl('scoped-serve-test.txt', Carbon::now()->addMinute());

        $this->assertNotEmpty($url);
        $this->assertStringContainsString('scoped-prefix/scoped-serve-test.txt', $url);
    }

    public function testScopedDiskCanServeFileViaTemporaryUrl()
    {
        $url = Storage::disk('scoped')->temporaryUrl('scoped-serve-test.txt', Carbon::now()->addMinute());

        $response = $this->get($url);

        $this->assertSame('Scoped Hello World', $response->streamedContent());
    }

    public function testScopedDiskTemporaryUrlReturns404ForMissingFile()
    {
        $url = Storage::disk('scoped')->temporaryUrl('missing-file.txt', Carbon::now()->addMinute());

        $response = $this->get($url);

        $response->assertNotFound();
    }

    public function testScopedDiskTemporaryUrlReturns403ForWrongSignature()
    {
        $url = Storage::disk('scoped')->temporaryUrl('scoped-serve-test.txt', Carbon::now()->addMinute());

        $url = $url.'c';

        $response = $this->get($url);

        $response->assertForbidden();
    }

    public function testNestedScopedDiskCanServeFileViaTemporaryUrl()
    {
        $this->app['config']->set('filesystems.disks.nested-scoped', [
            'driver' => 'scoped',
            'disk' => 'scoped',
            'prefix' => 'nested',
        ]);

        Storage::disk('local')->put('scoped-prefix/nested/nested-test.txt', 'Nested Hello');

        $url = Storage::disk('nested-scoped')->temporaryUrl('nested-test.txt', Carbon::now()->addMinute());

        $this->assertStringContainsString('scoped-prefix/nested/nested-test.txt', $url);

        $response = $this->get($url);

        $this->assertSame('Nested Hello', $response->streamedContent());

        Storage::disk('local')->delete('scoped-prefix/nested/nested-test.txt');
    }

    public function testScopedDiskProvidesTemporaryUploadUrls()
    {
        $this->assertTrue(Storage::disk('scoped')->providesTemporaryUploadUrls());
    }

    public function testScopedDiskCanGenerateTemporaryUploadUrls()
    {
        $result = Storage::disk('scoped')->temporaryUploadUrl('upload-test.txt', Carbon::now()->addMinute());

        $this->assertIsArray($result);
        $this->assertArrayHasKey('url', $result);
        $this->assertArrayHasKey('headers', $result);
        $this->assertStringContainsString('scoped-prefix/upload-test.txt', $result['url']);
    }
}
