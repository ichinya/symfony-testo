<?php

declare(strict_types=1);

namespace App\Tests;

use SymfonyTesto\WebTestCase;

final class HealthTest extends WebTestCase
{
    public function testHealth(): void
    {
        $this->client->request('GET', '/health');

        $this->response()
            ->assertStatus(200)
            ->assertJsonPath('environment', 'test');
    }
}
