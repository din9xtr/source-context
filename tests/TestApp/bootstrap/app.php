<?php

use Din9xtr\SourceContext\Tests\TestApp\App\TestInterface;
use Din9xtr\SourceContext\Tests\TestApp\App\TestService;
use Illuminate\Foundation\Application;
use Din9xtr\SourceContext\Integration\LaravelServiceProvider;
use Illuminate\Support\Facades\Facade;

$appBasePath = dirname(__DIR__);

$app = new Application($appBasePath);

$app->instance('config', new \Illuminate\Config\Repository([
    'source-context' => require __DIR__ . '/../config/source-context.php',
]));
$app->bind(TestInterface::class, TestService::class);

$app->register(LaravelServiceProvider::class);

Facade::setFacadeApplication($app);

return $app;