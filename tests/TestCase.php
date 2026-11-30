<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Contracts\Console\Kernel;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = require __DIR__ . '/../bootstrap/app.php';

        // Cache de config aponta para o .env local e ignora o DB_DATABASE do phpunit.xml.
        $cachedConfig = $app->getCachedConfigPath();
        if (is_file($cachedConfig)) {
            unlink($cachedConfig);
        }

        $app->make(Kernel::class)->bootstrap();

        $app->config->set('database.default', 'mariadb');
        $app->config->set('database.connections.mariadb.host', 'mariadb');
        $app->config->set('database.connections.mariadb.port', 3306);
        $app->config->set('database.connections.mariadb.database', 'kanban_test');
        $app->config->set('database.connections.mariadb.username', 'kanban');
        $app->config->set('database.connections.mariadb.password', 'kanban_secret');

        return $app;
    }
}