<?php

namespace Din9xtr\SourceContext\Tests\TestApp\App;

use Din9xtr\SourceContext\Contract\SourceContextInterface;
use Din9xtr\SourceContext\Contract\SourceInterface;

readonly class TestServiceInstance
{
    public function __construct(
        private SourceContextInterface $context,
        private TestInterface $testService,

    ) {
    }

    public function exec(): ?SourceInterface
    {
        $this->context->set(NoSource::CLI);
        return $this->testService->process();
    }

    public function execAllowed(): ?SourceInterface
    {
        return $this->testService->process();
    }
}