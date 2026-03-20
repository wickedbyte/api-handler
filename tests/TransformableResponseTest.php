<?php

declare(strict_types=1);

namespace WickedByte\Tests\ApiHandler;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use WickedByte\ApiHandler\ResponseFactory;
use WickedByte\ApiHandler\TransformableResource;
use WickedByte\ApiHandler\TransformableResponse;
use WickedByte\ApiHandler\Transformer;

final class TransformableResponseTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @var ObjectProphecy<ResponseFactory>
     */
    private ObjectProphecy $factory;

    /**
     * @var ObjectProphecy<ResponseInterface>
     */
    private ObjectProphecy $realized_response;

    private TransformableResource $transformable_resource;

    protected function setUp(): void
    {
        $this->realized_response = $this->prophesize(ResponseInterface::class);

        $resource = new \stdClass();
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $transformer = $this->prophesize(Transformer::class)->reveal();

        $this->transformable_resource = new TransformableResource(
            $resource,
            $request,
            $transformer,
        );

        $this->factory = $this->prophesize(ResponseFactory::class);
        $this->factory->make($this->transformable_resource, 200)
            ->willReturn($this->realized_response->reveal());
    }

    #[Test]
    public function transformableResourceIsAccessible(): void
    {
        $sut = new TransformableResponse(
            $this->transformable_resource,
            $this->factory->reveal(),
        );
        self::assertSame($this->transformable_resource, $sut->transformable_resource);
    }

    #[Test]
    public function withTransformableResourceReplacesTransformableResource(): void
    {
        $resource = new \stdClass();
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $transformer = $this->prophesize(Transformer::class)->reveal();

        $other = new TransformableResource(
            $resource,
            $request,
            $transformer,
        );

        $sut = new TransformableResponse(
            $this->transformable_resource,
            $this->factory->reveal(),
        );

        $other_response = $this->prophesize(ResponseInterface::class);
        $other_response->getReasonPhrase()->willReturn('test');
        $this->factory->make($other, 200)
            ->willReturn($other_response->reveal());

        $mutated = $sut->withTransformableResource($other);

        self::assertNotSame($sut, $mutated);
        self::assertSame($other, $mutated->transformable_resource);
        self::assertSame('test', $mutated->getReasonPhrase());

        self::assertSame($this->transformable_resource, $sut->transformable_resource);
    }

    #[Test]
    #[DataProvider('provideWithMethods')]
    public function withMethodsRealizeResponseOnceAndReturn(string $method, array $args): void
    {
        $this->factory->make($this->transformable_resource, 200)->shouldBeCalledOnce();

        $sut = new TransformableResponse(
            $this->transformable_resource,
            $this->factory->reveal(),
        );

        $mutated_response = $this->prophesize(ResponseInterface::class)->reveal();

        /** @phpstan-ignore method.nonObject */
        $this->realized_response->$method(...$args)->willReturn($mutated_response);

        // make should only be called once
        /** @phpstan-ignore method.nonObject */
        self::assertSame($mutated_response, $sut->$method(...$args)->getWrapped());
        /** @phpstan-ignore method.nonObject */
        self::assertSame($mutated_response, $sut->$method(...$args)->getWrapped());
    }

    #[Test]
    #[DataProvider('provideGetMethods')]
    public function getMethodsRealizeResponseOnceAndPassResponse(string $method, array $args, mixed $return): void
    {
        $this->factory->make($this->transformable_resource, 200)->shouldBeCalledOnce();

        $sut = new TransformableResponse(
            $this->transformable_resource,
            $this->factory->reveal(),
        );

        /** @phpstan-ignore method.nonObject */
        $this->realized_response->$method(...$args)->willReturn($return);

        // make should only be called once
        self::assertSame($return, $sut->$method(...$args));
        self::assertSame($return, $sut->$method(...$args));
    }

    #[Test]
    public function getStatusCodeDelegatesToWrappedResponseWhenRealized(): void
    {
        $this->realized_response->getStatusCode()->willReturn(200);
        $this->realized_response->withProtocolVersion('2.0')
            ->willReturn($this->realized_response->reveal());

        $sut = new TransformableResponse(
            $this->transformable_resource,
            $this->factory->reveal(),
        );

        // Trigger realization via a with*() method
        $sut->withProtocolVersion('2.0');

        // Now getStatusCode() should delegate to the wrapped response
        self::assertSame(200, $sut->getStatusCode());
    }

    #[Test]
    public function getStatusCodeDoesNotRealizeResponse(): void
    {
        $this->factory->make(Argument::cetera(), 200)
            ->shouldNotBeCalled();

        $sut = new TransformableResponse($this->transformable_resource, $this->factory->reveal());
        self::assertSame(200, $sut->getStatusCode());
    }

    #[Test]
    public function withTransformableResourcePreservesStatusCode(): void
    {
        $resource = new \stdClass();
        $request = $this->prophesize(ServerRequestInterface::class)->reveal();
        $transformer = $this->prophesize(Transformer::class)->reveal();

        $other = new TransformableResource(
            $resource,
            $request,
            $transformer,
        );

        $factory = $this->prophesize(ResponseFactory::class);
        $response201 = $this->prophesize(ResponseInterface::class);
        $response201->getStatusCode()->willReturn(201);
        $factory->make($this->transformable_resource, 201)
            ->willReturn($response201->reveal());
        $factory->make($other, 201)
            ->willReturn($response201->reveal());

        $sut = new TransformableResponse(
            $this->transformable_resource,
            $factory->reveal(),
            201,
        );

        $mutated = $sut->withTransformableResource($other);

        self::assertSame(201, $mutated->getStatusCode());
    }

    public static function provideWithMethods(): \Generator
    {
        yield "withStatus(200)" => ['withStatus', [200, '']];
        yield "withProtocolVersion('1.1')" => ['withProtocolVersion', ['1.1']];

        yield "withHeader('test', 'line one')" => ['withHeader', ['test', 'line one']];
        yield "withAddedHeader('test', 'line one')" => ['withAddedHeader', ['test', 'line one']];
        yield "withoutHeader('test')" => ['withoutHeader', ['test']];

        $stream = self::createStub(StreamInterface::class);

        yield "withBody(StreamInterface)" => ['withBody', [$stream]];
    }

    public static function provideGetMethods(): \Generator
    {
        yield "getReasonPhrase() => ''" => ['getReasonPhrase', [], ''];
        yield "getReasonPhrase() => 'OK'" => ['getReasonPhrase', [], 'OK'];

        yield "getProtocolVersion() => '1.1'" => ['getProtocolVersion', [], '1.1'];
        yield "getProtocolVersion() => '1.0'" => ['getProtocolVersion', [], '1.0'];

        $header = [
            'line one',
            'line two',
        ];

        $headers = [
            'test' => $header,
        ];

        yield "getHeaders()" => ['getHeaders', [], $headers];
        yield "getHeader('test)" => ['getHeader', ['test'], $header];

        yield "hasHeader('test) => true" => ['hasHeader', ['test'], true];
        yield "hasHeader('test) => false" => ['hasHeader', ['test'], false];

        yield "getHeaderLine('test)" => ['getHeaderLine', ['test'], 'line one, line two'];

        $stream = self::createStub(StreamInterface::class);

        yield "getBody()" => ['getBody', [], $stream];
    }
}
