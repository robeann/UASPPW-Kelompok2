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
        $database = $app->make('db')->connection();

        // RefreshDatabase dapat menghapus semua tabel pada koneksi aktif.
        if ($database->getDriverName() !== 'mysql' || $database->getDatabaseName() !== 'webbemp_test') {
            throw new RuntimeException('Tes hanya boleh berjalan di MySQL webbemp_test.');
        }

        return $app;
    }
}
