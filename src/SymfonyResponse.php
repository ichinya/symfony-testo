<?php

declare(strict_types=1);

namespace SymfonyTesto;

use Symfony\Component\HttpFoundation\Response;
use Testo\Assert;

final readonly class SymfonyResponse
{
    public function __construct(public Response $response)
    {
    }

    public function assertStatus(int $status): self
    {
        Assert::same($this->response->getStatusCode(), $status);

        return $this;
    }

    public function assertSuccessful(): self
    {
        Assert::true($this->response->isSuccessful(), 'HTTP '.$this->response->getStatusCode().' in the 2xx range');

        return $this;
    }

    public function assertHeader(string $name, string $value): self
    {
        Assert::same($this->response->headers->get($name), $value, 'HTTP header '.$name);

        return $this;
    }

    public function json(): mixed
    {
        $body = $this->response->getContent();
        if ($body === false) {
            throw new \LogicException('A streamed response has no buffered JSON body.');
        }

        return json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    }

    /** Use a list of keys for JSON properties containing literal dots. */
    public function assertJsonPath(string|array $path, mixed $expected): self
    {
        $keys = is_array($path) ? $path : explode('.', $path);
        $value = $this->json();
        foreach ($keys as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                Assert::fail('Missing JSON key '.$key);
            }
            $value = $value[$key];
        }
        Assert::same($value, $expected);

        return $this;
    }
}
