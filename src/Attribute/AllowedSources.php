<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Attribute;

use Attribute;
use Din9xtr\SourceContext\Contract\SourceInterface;

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION | Attribute::IS_REPEATABLE)]
final class AllowedSources
{
    /** @var array<SourceInterface> */
    public array $sources;

    /**
     * @param SourceInterface[] $sources
     */
    public function __construct(array $sources)
    {
        $this->sources = $sources;
    }
}
