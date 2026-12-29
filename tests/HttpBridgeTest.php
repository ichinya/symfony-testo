<?php

declare(strict_types=1);

namespace SymfonyTesto\Tests;

use SymfonyTesto\WebTestCase;
use Testo\Assert;

final class HttpBridgeTest extends WebTestCase
{
    public function testJsonResponseAndHeaders(): void
    {
        $this->client->jsonRequest('POST', '/echo', ['ids' => [3], 'a.b' => null]);

        $this->response()
            ->assertSuccessful()
            ->assertStatus(200)
            ->assertHeader('x-fixture', 'echo')
            ->assertJsonPath('data.ids.0', 3)
            ->assertJsonPath(['data', 'a.b'], null)
            ->assertJsonPath('user', null);
    }

    public function testDefaultClientRebootsBetweenRequests(): void
    {
        $this->client->request('GET', '/echo');
        $first = $this->getContainer();
        $this->client->request('GET', '/echo');

        Assert::notSame($this->getContainer(), $first);
        $this->assertResponseIsSuccessful();
        $this->response()->assertJsonPath('request', 1);
    }

    public function testLoginUsesTheSymfonyFirewall(): void
    {
        $provider = $this->getContainer()->get('security.user.provider.concrete.fixtures');
        $this->client->loginUser($provider->loadUserByIdentifier('alice'));
        $this->client->request('GET', '/echo');
        $this->assertResponseStatusCodeSame(200);
        $this->response()->assertJsonPath('user', 'alice');
    }
}
