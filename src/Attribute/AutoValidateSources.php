<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final class AutoValidateSources
{
    public function __construct()
    {
    }
}