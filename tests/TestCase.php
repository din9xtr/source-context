<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): \Illuminate\Foundation\Application
    {
        return require __DIR__ . '/TestApp/bootstrap/app.php';
    }
}
