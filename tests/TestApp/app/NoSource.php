<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Tests\TestApp\App;

use Din9xtr\SourceContext\Contract\SourceInterface;

enum NoSource: string implements SourceInterface
{
    case API = 'api';
    case WEB = 'web';
    case QUEUE = 'queue';
    case CLI = 'cli';
    case CRON = 'cron';
    case TEST = 'test';

    public function is(self|string|SourceInterface $other): bool
    {
        return $this->value === (string)$other;
    }
}
