<?php

declare(strict_types=1);

namespace SymfonyTesto\Tests\Fixtures;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class EchoController
{
    private int $requests = 0;

    public function __construct(private readonly TokenStorageInterface $tokens)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        return new JsonResponse([
            'request' => ++$this->requests,
            'data' => $request->isMethod('POST') ? $request->toArray() : [],
            'user' => $this->tokens->getToken()?->getUser()?->getUserIdentifier(),
        ], headers: ['X-Fixture' => 'echo']);
    }
}
