<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Implementation;

use Din9xtr\SourceContext\Contract\SourceContextInterface;
use Din9xtr\SourceContext\Contract\SourceInterface;

final class StaticSourceContext implements SourceContextInterface
{
    private static ?SourceInterface $current = null;

    public function set(SourceInterface $source): void
    {
        self::$current = $source;
    }

    public function get(): ?SourceInterface
    {
        return self::$current;
    }

    public function reset(): void
    {
        self::$current = null;
    }

    public function run(SourceInterface $source, callable $cb): mixed
    {
        $prev = self::$current;
        $this->set($source);
        try {
            return $cb();
        } finally {
            self::$current = $prev;
        }
    }
}
