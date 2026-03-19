<?php

declare(strict_types=1);

namespace WickedByte\ApiHandler;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

interface HandlerFactory
{
    public function makeForRequest(ServerRequestInterface $request): RequestHandlerInterface;

    public function canHandle(ServerRequestInterface $request): bool;
}
