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
use WickedByte\ApiHandler\Hydrator;
use WickedByte\ApiHandler\Resolver;
use WickedByte\ApiHandler\ResponseFactory;
use WickedByte\ApiHandler\TransformableResource;
use WickedByte\ApiHandler\Transformer;
use WickedByte\ApiHandler\UpdateHandler;

final class UpdateHandlerTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @var ObjectProphecy<ResponseFactory>
     */
    private ObjectProphecy $factory;

    /**
     * @var ObjectProphecy<Hydrator>
     */
    private ObjectProphecy $hydrator;

    /**
     * @var ObjectProphecy<Resolver>
     */
    private ObjectProphecy $resolver;

    /**
     * @var ObjectProphecy<Transformer>
     */
    private ObjectProphecy $transformer;

    private UpdateHandler $sut;

    protected function setUp(): void
    {
        $this->resolver = $this->prophesize(Resolver::class);
        $this->hydrator = $this->prophesize(Hydrator::class);
        $this->transformer = $this->prophesize(Transformer::class);

        $this->sut = new UpdateHandler(
            $this->resolver->reveal(),
            $this->hydrator->reveal(),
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
    public function handleUpdatesResourceAndReturns200Response(): void
    {
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $resource = new stdClass();
        $this->resolver->resolve($request)->willReturn($resource);

        $updated = new stdClass();
        $this->hydrator->update($request, $resource)->willReturn($updated)->shouldBeCalledOnce();

        $response = $this->prophesize(ResponseInterface::class)->reveal();
        $this->factory->make(new TransformableResource($updated, $request, $this->transformer->reveal()), 200)
            ->willReturn($response);

        $this->sut->setResponseFactory($this->factory->reveal());

        self::assertSame($response, $this->sut->handle($request));
    }

    #[Test]
    public function handleResolvesResourceAndAllowsNullUpdatedResource(): void
    {
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $resource = new stdClass();
        $this->resolver->resolve($request)->willReturn($resource);

        $this->hydrator->update($request, $resource)->willReturn(null)->shouldBeCalledOnce();

        $response = $this->prophesize(ResponseInterface::class)->reveal();
        $this->factory->make(null, 204)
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

        $updated = new stdClass();
        $this->hydrator->update($request, $resource)->willReturn($updated)->shouldBeCalledOnce();

        $response = $this->prophesize(ResponseInterface::class)->reveal();
        $this->factory->make(new TransformableResource($updated, $request, $this->transformer->reveal()), 200)
            ->willReturn($response);

        DefaultFactory::setDefaultResponseFactory($this->factory->reveal());

        // Do NOT call setResponseFactory() -- rely on the DefaultFactory fallback
        $handler = new UpdateHandler(
            $this->resolver->reveal(),
            $this->hydrator->reveal(),
            $this->transformer->reveal(),
        );

        self::assertSame($response, $handler->handle($request));
    }
}
