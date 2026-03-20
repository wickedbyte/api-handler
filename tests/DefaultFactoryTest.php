<?php

declare(strict_types=1);

namespace WickedByte\Tests\ApiHandler;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use WickedByte\ApiHandler\DefaultFactory;
use WickedByte\ApiHandler\ResponseFactory;
use WickedByte\ApiHandler\TransformableResponseFactory;

final class DefaultFactoryTest extends TestCase
{
    use ProphecyTrait;

    protected function tearDown(): void
    {
        $ref = new \ReflectionClass(DefaultFactory::class);
        $prop = $ref->getProperty('factory');
        $prop->setValue(null, null);
    }

    #[Test]
    public function getDefaultResponseFactoryThrowsWhenNotSet(): void
    {
        $this->expectException(\LogicException::class);
        DefaultFactory::getDefaultResponseFactory();
    }

    #[Test]
    public function setDefaultResponseFactorySetsFactory(): void
    {
        $factory = $this->prophesize(ResponseFactory::class)->reveal();
        DefaultFactory::setDefaultResponseFactory($factory);

        self::assertSame($factory, DefaultFactory::getDefaultResponseFactory());
    }

    #[Test]
    public function setFactoriesConstructsAndRegistersTransformableResponseFactory(): void
    {
        $responseFactory = $this->prophesize(ResponseFactoryInterface::class)->reveal();
        $streamFactory = $this->prophesize(StreamFactoryInterface::class)->reveal();

        DefaultFactory::setFactories($responseFactory, $streamFactory);

        self::assertInstanceOf(TransformableResponseFactory::class, DefaultFactory::getDefaultResponseFactory());
    }
}
