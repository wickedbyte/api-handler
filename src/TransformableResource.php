<?php

declare(strict_types=1);

namespace WickedByte\ApiHandler;

use Psr\Http\Message\ServerRequestInterface;

/**
 * @see \WickedByte\Tests\ApiHandler\TransformableResourceTest
 */
readonly class TransformableResource
{
    public function __construct(
        public object $resource,
        public ServerRequestInterface $request,
        public Transformer $transformer,
    ) {
    }

    public function getContent(): mixed
    {
        return $this->transformer->transform($this->resource, $this->request);
    }
}
