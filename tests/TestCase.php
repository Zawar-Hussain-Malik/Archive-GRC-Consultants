<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $driver = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$driver}.database");
        if (in_array($driver, ['mysql', 'mariadb'], true) && $database !== 'archive_laravel_testing') {
            throw new RuntimeException('Integration tests may only use archive_laravel_testing, never the application database.');
        }

        return $app;
    }
}
