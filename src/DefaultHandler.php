<?php

declare(strict_types=1);

namespace WickedByte\ApiHandler;

abstract class DefaultHandler implements Handler
{
    private ResponseFactory|null $factory = null;

    public function setResponseFactory(ResponseFactory $factory): void
    {
        $this->factory = $factory;
    }

    protected function getResponseFactory(): ResponseFactory
    {
        return $this->factory ??= DefaultFactory::getDefaultResponseFactory();
    }
}
