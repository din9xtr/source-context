<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Contract;

interface SourceContextInterface
{
    public function set(SourceInterface $source): void;

    public function get(): ?SourceInterface;

    public function reset(): void;

    public function run(SourceInterface $source, callable $cb): mixed;
}
