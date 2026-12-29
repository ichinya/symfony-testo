<?php

declare(strict_types=1);

namespace SymfonyTesto;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Testo\Lifecycle\BeforeTest;

abstract class WebTestCase extends KernelTestCase
{
    protected const REBOOT_BETWEEN_REQUESTS = true;

    protected KernelBrowser $client;

    #[BeforeTest(priority: 80)]
    final public function createClient(): void
    {
        $this->client = $this->getContainer()->get('test.client');
        if (!static::REBOOT_BETWEEN_REQUESTS) {
            $this->client->disableReboot();
        }
    }

    final protected function response(): SymfonyResponse
    {
        return new SymfonyResponse($this->client->getResponse());
    }

    final protected function assertResponseIsSuccessful(): void
    {
        $this->response()->assertSuccessful();
    }

    final protected function assertResponseStatusCodeSame(int $expected): void
    {
        $this->response()->assertStatus($expected);
    }
}
