<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Facade;

use Din9xtr\SourceContext\Contract\SourceInterface;
use Psr\Container\ContainerInterface;
use Din9xtr\SourceContext\Contract\SourceContextInterface;
use Din9xtr\SourceContext\Implementation\StaticSourceContext;

final class SourceFacade
{
    private static ?ContainerInterface $container = null;
    private static ?SourceContextInterface $instance = null;


    public static function setContainer(ContainerInterface $container): void
    {
        self::$container = $container;
    }


    public static function setInstance(SourceContextInterface $instance): void
    {
        self::$instance = $instance;
    }

    private static function resolve(): SourceContextInterface
    {
        if (self::$instance !== null) {
            return self::$instance;
        }


        if ((self::$container !== null) && self::$container->has(SourceContextInterface::class)) {
            $instance = self::$container->get(SourceContextInterface::class);


            if ($instance instanceof SourceContextInterface) {
                // Cache for subsequent calls
                self::$instance = $instance;
                return $instance;
            }
        }


        self::$instance = new StaticSourceContext();
        return self::$instance;
    }


    public static function set(SourceInterface $source): void
    {
        self::resolve()->set($source);
    }


    public static function get(): ?SourceInterface
    {
        return self::resolve()->get();
    }


    public static function reset(): void
    {
        self::resolve()->reset();
    }


    public static function run(SourceInterface $source, callable $cb): mixed
    {
        return self::resolve()->run($source, $cb);
    }
}
