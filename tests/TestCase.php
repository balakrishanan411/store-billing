<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Monolog\Handler\NullHandler;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must not write PDF bills or "sent" emails into the real folders.
        Storage::fake('local');
        config(['logging.channels.emails' => ['driver' => 'monolog', 'handler' => NullHandler::class]]);
    }
}
