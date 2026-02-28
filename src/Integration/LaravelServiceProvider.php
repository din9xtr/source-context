<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Integration;

use Din9xtr\SourceContext\Proxy\ProxyGenerator;
use FilesystemIterator;
use Illuminate\Foundation\Application;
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
            /** @phpstan-param class-string $class */
            $this->app->bind($class, function (Application $app) use ($class): object {
                /** @var object $instance */
                $instance = $app->build($class);

                /** @var SourceContextInterface $context */
                $context = $app->make(SourceContextInterface::class);

                /** @phpstan-return object */
                return ProxyGenerator::createProxy($instance, $context);
            });
        }
    }

    public function boot(): void
    {
        SourceFacade::setContainer($this->app);
    }

    /**
     * @return class-string[]
     */
    private function discoverClasses(): array
    {
        $configClasses = config('source-context.auto_validate_classes', []);
        if (!is_array($configClasses)) {
            $configClasses = [];
        }

        $configClasses = array_filter($configClasses, static fn($c) => is_string($c) && class_exists($c));

        return $configClasses ?: $this->scanForClasses();
    }

    /**
     * @return class-string[]
     */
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
            if (!is_object($file) || !method_exists($file, 'getPathname')) {
                continue;
            }

            $pathname = $file->getPathname();
            if (!is_string($pathname)) {
                continue;
            }

            $handle = fopen($pathname, 'rb');
            if ($handle === false) {
                continue;
            }

            $lengthConfig = config('source-context.scan_chunk_size', 2048);
            $length = is_int($lengthConfig) && $lengthConfig > 0 ? $lengthConfig : 2048;

            $content = fread($handle, $length);
            fclose($handle);

            if (!is_string($content)) {
                continue;
            }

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