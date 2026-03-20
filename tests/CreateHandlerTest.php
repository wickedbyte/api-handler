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
use WickedByte\ApiHandler\CreateHandler;
use WickedByte\ApiHandler\DefaultFactory;
use WickedByte\ApiHandler\Hydrator;
use WickedByte\ApiHandler\ResponseFactory;
use WickedByte\ApiHandler\TransformableResource;
use WickedByte\ApiHandler\Transformer;

final class CreateHandlerTest extends TestCase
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
     * @var ObjectProphecy<Transformer>
     */
    private ObjectProphecy $transformer;

    private CreateHandler $sut;

    protected function setUp(): void
    {
        $this->hydrator = $this->prophesize(Hydrator::class);
        $this->transformer = $this->prophesize(Transformer::class);

        $this->sut = new CreateHandler(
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
    public function handleCreatesResourceAndReturns201Response(): void
    {
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $created = new stdClass();
        $this->hydrator->create($request)->willReturn($created)->shouldBeCalledOnce();

        $response = $this->prophesize(ResponseInterface::class)->reveal();
        $transformable_resource = new TransformableResource($created, $request, $this->transformer->reveal());
        $this->factory->make($transformable_resource, 201)
            ->willReturn($response);

        $this->sut->setResponseFactory($this->factory->reveal());

        self::assertSame($response, $this->sut->handle($request));
    }

    #[Test]
    public function handleAllowsNullResourceAndReturnsAccepted(): void
    {
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $this->hydrator->create($request)->willReturn(null)->shouldBeCalledOnce();

        $this->sut->setResponseFactory($this->factory->reveal());
        $response = $this->prophesize(ResponseInterface::class)->reveal();
        $this->factory->make(null, 204)
            ->willReturn($response);

        self::assertSame($response, $this->sut->handle($request));
    }

    #[Test]
    public function handleUsesDefaultFactoryFallbackWhenNoFactorySet(): void
    {
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $created = new stdClass();
        $this->hydrator->create($request)->willReturn($created)->shouldBeCalledOnce();

        $response = $this->prophesize(ResponseInterface::class)->reveal();
        $transformable_resource = new TransformableResource($created, $request, $this->transformer->reveal());
        $this->factory->make($transformable_resource, 201)
            ->willReturn($response);

        DefaultFactory::setDefaultResponseFactory($this->factory->reveal());

        // Do NOT call setResponseFactory() -- rely on the DefaultFactory fallback
        $handler = new CreateHandler(
            $this->hydrator->reveal(),
            $this->transformer->reveal(),
        );

        self::assertSame($response, $handler->handle($request));
    }
}
