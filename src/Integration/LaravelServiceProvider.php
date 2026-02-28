<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Integration;

use Din9xtr\SourceContext\Proxy\ProxyGenerator;
use FilesystemIterator;
use Illuminate\Support\ServiceProvider;
use Din9xtr\SourceContext\Facade\SourceFacade;
use Din9xtr\SourceContext\Attribute\AutoValidateSources;
use Din9xtr\SourceContext\Contract\SourceContextInterface;
use Din9xtr\SourceContext\Implementation\InMemorySourceContext;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use RegexIterator;

final class LaravelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SourceContextInterface::class, InMemorySourceContext::class);

        $classesWithAttribute = $this->discoverClasses();

        foreach ($classesWithAttribute as $class) {
            $this->app->bind($class, function ($app) use ($class) {
                $instance = $app->build($class);
                $context = $app->make(SourceContextInterface::class);

                return ProxyGenerator::createProxy($instance, $context);
            });
        }
    }

    public function boot(): void
    {
        SourceFacade::setContainer($this->app);
    }

    private function discoverClasses(): array
    {
        $configClasses = config('source-context.auto_validate_classes', []);
        if (!empty($configClasses)) {
            return $configClasses;
        }

        return $this->scanForClasses();
    }

    private function scanForClasses(): array
    {
        $classes = [];
        $path = app_path();

        if (!is_dir($path)) {
            return $classes;
        }

        $directory = new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS);
        $iterator = new RecursiveIteratorIterator($directory);
        $filtered = new RegexIterator($iterator, '/\.php$/');

        foreach ($filtered as $file) {
            $handle = fopen($file->getPathname(), 'rb');
            $content = fread($handle, config('source-context.scan_chunk_size', 2048));
            fclose($handle);

            if (!str_contains($content, '#[AutoValidateSources') &&
                !str_contains($content, '#[\\AutoValidateSources')) {
                continue;
            }

            if (preg_match('/namespace\s+([^;]+);.*?class\s+(\w+)/s', $content, $matches)) {
                $className = $matches[1] . '\\' . $matches[2];

                if (class_exists($className)) {
                    $reflection = new ReflectionClass($className);
                    if (!empty($reflection->getAttributes(AutoValidateSources::class))) {
                        $classes[] = $className;
                    }
                }
            }
        }

        return $classes;
    }
}