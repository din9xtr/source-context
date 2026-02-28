<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Contract;

interface SourceInterface
{
    public function is(self|string $other): bool;
    
}
