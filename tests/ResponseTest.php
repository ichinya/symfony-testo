<?php

declare(strict_types=1);

namespace SymfonyTesto\Tests;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use SymfonyTesto\SymfonyResponse;
use Testo\Assert;
use Testo\Expect;

final class ResponseTest
{
    public function testJsonScalarRetainsItsType(): void
    {
        $response = new SymfonyResponse(new Response('false'));
        Assert::false($response->json());
    }

    public function testInvalidJsonDoesNotSilentlyBecomeNull(): void
    {
        $response = new SymfonyResponse(new Response('{'));
        Expect::exception(\JsonException::class);
        $response->json();
    }

    public function testStreamedBodyIsNotConsumed(): void
    {
        $response = new SymfonyResponse(new StreamedResponse());
        Expect::exception(\LogicException::class)->withMessageContaining('streamed response');
        $response->json();
    }
}
