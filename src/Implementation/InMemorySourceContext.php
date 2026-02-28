<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Implementation;

use Din9xtr\SourceContext\Contract\SourceContextInterface;
use Din9xtr\SourceContext\Contract\SourceInterface;

final class InMemorySourceContext implements SourceContextInterface
{
    private ?SourceInterface $current = null;

    public function set(SourceInterface $source): void
    {
        $this->current = $source;
    }

    public function get(): ?SourceInterface
    {
        return $this->current;
    }

    public function reset(): void
    {
        $this->current = null;
    }

    public function run(SourceInterface $source, callable $cb): mixed
    {
        $prev = $this->current;
        $this->set($source);
        try {
            return $cb();
        } finally {
            $this->current = $prev;
        }
    }
}
