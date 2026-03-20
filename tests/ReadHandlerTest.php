<?php

declare(strict_types=1);

namespace WickedByte\Tests\ApiHandler;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use stdClass;
use WickedByte\ApiHandler\DefaultFactory;
use WickedByte\ApiHandler\ReadHandler;
use WickedByte\ApiHandler\Resolver;
use WickedByte\ApiHandler\ResponseFactory;
use WickedByte\ApiHandler\TransformableResource;
use WickedByte\ApiHandler\Transformer;

final class ReadHandlerTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @var ObjectProphecy<ResponseFactory>
     */
    private ObjectProphecy $factory;

    /**
     * @var ObjectProphecy<Resolver>
     */
    private ObjectProphecy $resolver;

    /**
     * @var ObjectProphecy<Transformer>
     */
    private ObjectProphecy $transformer;

    private ReadHandler $sut;

    protected function setUp(): void
    {
        $this->resolver = $this->prophesize(Resolver::class);
        $this->transformer = $this->prophesize(Transformer::class);

        $this->sut = new ReadHandler(
            $this->resolver->reveal(),
            $this->transformer->reveal(),
        );

        $this->factory = $this->prophesize(ResponseFactory::class);
    }

    protected function tearDown(): void
    {
        $ref = new \ReflectionClass(DefaultFactory::class);
        $prop = $ref->getProperty('factory');
        $prop->setValue(null, null);
    }

    #[Test]
    public function handleResolvesResourceAndReturnsResource(): void
    {
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $resource = new stdClass();
        $this->resolver->resolve($request)->willReturn($resource);

        $response = $this->prophesize(ResponseInterface::class)->reveal();
        $this->factory->make(new TransformableResource($resource, $request, $this->transformer->reveal()), 200)
            ->willReturn($response);

        $this->sut->setResponseFactory($this->factory->reveal());

        self::assertSame($response, $this->sut->handle($request));
    }

    #[Test]
    public function handleUsesDefaultFactoryFallbackWhenNoFactorySet(): void
    {
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $resource = new stdClass();
        $this->resolver->resolve($request)->willReturn($resource);

        $response = $this->prophesize(ResponseInterface::class)->reveal();
        $this->factory->make(new TransformableResource($resource, $request, $this->transformer->reveal()), 200)
            ->willReturn($response);

        DefaultFactory::setDefaultResponseFactory($this->factory->reveal());

        // Do NOT call setResponseFactory() -- rely on the DefaultFactory fallback
        $handler = new ReadHandler(
            $this->resolver->reveal(),
            $this->transformer->reveal(),
        );

        self::assertSame($response, $handler->handle($request));
    }
}
