<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Tests;

use Din9xtr\SourceContext\Contract\SourceContextInterface;
use Din9xtr\SourceContext\Tests\TestApp\App\NoSource;
use Din9xtr\SourceContext\Tests\TestApp\App\TestInterface;
use Din9xtr\SourceContext\Tests\TestApp\App\TestServiceInstance;
use Illuminate\Contracts\Container\BindingResolutionException;
use ReflectionException;
use ReflectionProperty;
use RuntimeException;

final class TestServiceIntegrationTest extends TestCase
{
    /**
     * @throws BindingResolutionException
     */
    public function testThrowsExceptionWhenSourceNotAllowed(): void
    {
        $app = $this->createApplication();

        $instance = $app->make(TestServiceInstance::class);

        $this->expectException(RuntimeException::class);

        $instance->exec();
    }

    /**
     * @throws BindingResolutionException
     * @throws ReflectionException
     */
    public function testWorksWhenSourceAllowed(): void
    {
        $app = $this->createApplication();

        $instance = $app->make(TestServiceInstance::class);

        $reflection = new ReflectionProperty($instance, 'context');
        $context = $reflection->getValue($instance);

        $context->set(NoSource::API);

        $result = $instance->execAllowed();

        $this->assertEquals(NoSource::API, $result);
    }

    /**
     * @throws BindingResolutionException
     */
    public function testManyProcessThrowsWhenSourceNotAllowed(): void
    {
        $app = $this->createApplication();

        $service = $app->make(TestInterface::class);
        $context = $app->make(SourceContextInterface::class);

        $context->set(NoSource::API);

        $this->expectException(RuntimeException::class);

        $service->manyProcess();
    }

    /**
     * @throws BindingResolutionException
     */
    public function testManyProcessWorksForCli(): void
    {
        $app = $this->createApplication();

        $service = $app->make(TestInterface::class);
        $context = $app->make(SourceContextInterface::class);

        $context->set(NoSource::CLI);

        $result = $service->manyProcess();

        $this->assertEquals(NoSource::CLI, $result);
    }

    /**
     * @throws BindingResolutionException
     */
    public function testManyProcessWorksForQueue(): void
    {
        $app = $this->createApplication();

        $service = $app->make(TestInterface::class);
        $context = $app->make(SourceContextInterface::class);

        $context->set(NoSource::QUEUE);

        $result = $service->manyProcess();

        $this->assertEquals(NoSource::QUEUE, $result);
    }

}
