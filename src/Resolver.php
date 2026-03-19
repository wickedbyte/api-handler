<?php

declare(strict_types=1);

namespace WickedByte\ApiHandler;

use Psr\Http\Message\ServerRequestInterface;

/**
 * @template T of object
 */
interface Resolver
{
    /**
     * @phpstan-return T
     */
    public function resolve(ServerRequestInterface $request): object;
}
