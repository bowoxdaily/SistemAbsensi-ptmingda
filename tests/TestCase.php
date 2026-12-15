<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // ponytail: paksa sqlite :memory: walau bootstrap/cache/config.php ter-cache,
        // supaya test tidak pernah menyentuh DB MySQL asli. Hapus kalau ada test yang butuh DB nyata.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
    }
}
