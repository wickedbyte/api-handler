<?php

declare(strict_types=1);

namespace WickedByte\ApiHandler;

use Psr\Http\Server\RequestHandlerInterface;

interface Handler extends RequestHandlerInterface
{
    public function setResponseFactory(ResponseFactory $factory): void;
}
