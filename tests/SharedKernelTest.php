<?php

declare(strict_types=1);

namespace SymfonyTesto\Tests;

use SymfonyTesto\WebTestCase;
use Testo\Assert;

final class SharedKernelTest extends WebTestCase
{
    protected const REBOOT_BETWEEN_REQUESTS = false;

    public function testRequestsCanShareTheSameContainer(): void
    {
        $this->client->request('GET', '/echo');
        $first = $this->getContainer();
        $this->client->request('GET', '/echo');

        Assert::same($this->getContainer(), $first);
        $this->response()->assertJsonPath('request', 2);
    }
}
