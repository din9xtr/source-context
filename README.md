# Source Context Validation Library

A library for validating access to methods based on the source context (API, Web, CLI, etc.) using attributes and
dynamic proxies

---

## Features

- **Source Validation** — Restrict access to methods by source type
- **Dynamic Proxies** — Automatic generation of proxy classes
- **Attributes** — Simple declarative configuration via PHP attributes
- **Laravel Integration** — Ready-to-use Laravel integration
- **Multiple Contexts** — Support for various context implementations

---

## 📦 Installation

```bash
composer require din9xtr/source-context
```

---

## 🎯 Quick Start

### 1. Add an attribute to the class

```php
#[AutoValidateSources]
class UserService implements SomeInterface // it's important
{
    // ...
}
```

### 2. Protect methods with the AllowedSources attribute

```php
class UserService implements SomeInterface // it's important
{
    #[AllowedSources([Source::API, Source::WEB])]
    public function createUser(array $data): User
    {
    }

    #[AllowedSources([Source::CLI, Source::CRON])]
    public function listUsers(): void
    {
    }
}
```

### 3. Set the source context

```php
<?php

readonly class SomeInstance
{
    public function __construct(
        private SourceContextInterface $context,

    ) {
    }

    public function exec(): ?SourceInterface
    {
        $this->context->set(NoSource::CLI);
    }
}
```

---

## 📋 Components

### Attributes

- **AutoValidateSources** — Marks the class for automatic source validation

```php
#[AutoValidateSources]
class YourService
{
    // ...
}
```

- **AllowedSources** — Restricts access to the method to certain sources

```php
#[AllowedSources([Source::API, Source::WEB])]
public function someMethod(): void
{
    // ...
}
```

Throws exceptions if the source is not in
`#[AllowedSources([])]`

```text
RuntimeException: Method App\Service\UserService::createUser not allowed for source `name`
```

### Source Contexts

- **InMemorySourceContext** — In-memory context for request-response applications
- **StaticSourceContext** — Static context

### Enum Source

Supported sources:

```php
Source::API
Source::WEB
Source::QUEUE
Source::CLI
Source::CRON
Source::TEST
```

---

## Configuration

### Laravel Integration

The service provider automatically registers all classes with the `AutoValidateSources` attribute

Or you can specify them in the `source-context.php` configuration file

```php
<?php

declare(strict_types=1);

return [

    'auto_validate_classes' => [
        \YourApp\YourService::class,
    ],
    'scan_chunk_size' => 2048,
];
```

---

### Custom integration

```php
use App\SourceContext\Contract\SourceContextInterface;
use App\SourceContext\Implementation\InMemorySourceContext;

$context = new InMemorySourceContext();
$context->set(Source::API);

$service = new UserService();
$proxy = ProxyGenerator::createProxy($service, $context);
```

---

## Extension

### Adding new sources

```php
enum YourSource: string implements SourceInterface
{
    case API = 'api';
    case WEB = 'web';
    case NEW_SOURCE = 'new_source';

    public function is(self|string|SourceInterface $other): bool
    {
        return $this->value === (string) $other;
    }
}
```

## License

This project is open-source and available under the **[MIT License](LICENSE)**.

Copyright © 2026 Din9xtr