<?php

namespace Din9xtr\SourceContext\Tests\TestApp\App;

use Din9xtr\SourceContext\Attribute\AllowedSources;
use Din9xtr\SourceContext\Attribute\AutoValidateSources;
use Din9xtr\SourceContext\Contract\SourceContextInterface;
use Din9xtr\SourceContext\Contract\SourceInterface;

#[AutoValidateSources]
final readonly class TestService implements TestInterface
{
    public function __construct(private SourceContextInterface $context)
    {
    }

    #[AllowedSources([NoSource::API])]
    public function process(): ?SourceInterface
    {
        return $this->context->get();
    }

    #[AllowedSources([NoSource::CLI, NoSource::QUEUE])]
    public function manyProcess(): ?SourceInterface
    {
        return $this->context->get();
    }
}