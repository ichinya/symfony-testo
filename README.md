# Symfony Testo

Test Symfony applications with [Testo](https://php-testo.github.io/).
Use the standard Testo runner and assertions with a fresh Symfony kernel per test.
The bridge works without PHPUnit or Laravel.

## Installation

Requires PHP 8.2+, Symfony 7.4 or 8.x, and Testo `^0.10.63`.
Install the [Packagist package](https://packagist.org/packages/ichinya/symfony-testo)
as a development dependency from your application root.

```sh
composer require --dev ichinya/symfony-testo
```

For a new Testo setup, initialize the configuration once.

```sh
php vendor/bin/symfony-testo init
```

The initializer creates `tests/` and `testo.php`, leaving existing files intact.
If you have a Testo configuration, keep it. Use the default lifecycle and assertion
plugins. Add `new Testo\Convention\NamingConventionPlugin()` to the suite plugins
for `*Test.php` files with public `test…` methods.

Enable the Symfony testing services in `config/packages/test/framework.yaml`.

```yaml
framework:
    test: true
```

The generated configuration sets `APP_ENV=test` and loads `tests/bootstrap.php`
when present. Otherwise it loads Symfony Dotenv if available. Configure separate
test credentials, databases and transports before running the suite. The default
kernel is `App\Kernel`. For a different namespace set `KERNEL_CLASS`, or override
`protected function createKernel(): KernelInterface`.

## HTTP and JSON

```php
<?php

namespace App\Tests;

use SymfonyTesto\WebTestCase;

final class HealthTest extends WebTestCase
{
    public function testHealth(): void
    {
        $this->client->request('GET', '/health');
        $this->response()
            ->assertSuccessful()
            ->assertStatus(200)
            ->assertJsonPath('environment', 'test');
    }
}
```

```sh
php vendor/bin/testo run
php vendor/bin/testo run --path=tests/HealthTest.php
```

`$this->client` is Symfony's `KernelBrowser`. Use its `jsonRequest()` method for JSON
requests and `loginUser($user, 'main')` for a session-based firewall with SecurityBundle.
The client reboots the kernel between requests by default. To share the container
between requests in a test class, declare `protected const REBOOT_BETWEEN_REQUESTS = false;`.
Symfony can still reset individual services.

`$this->response()` wraps the last response. Use `assertHeader('X-Mode', 'test')`,
`assertJsonPath('items.0.id', 42)`, or `assertJsonPath(['a.b', 'id'], 42)` for
literal dotted keys. Comparisons are strict. A missing key fails even when the expected
value is null. `json()` decodes buffered content and throws on invalid JSON.
Access the original Symfony response through `$this->client->getResponse()`.
The helpers `assertResponseIsSuccessful()` and `assertResponseStatusCodeSame(200)`
are also available on `WebTestCase`.

## Kernel, console and Messenger

```php
<?php

namespace App\Tests;

use SymfonyTesto\KernelTestCase;
use Testo\Assert;

final class RoutesTest extends KernelTestCase
{
    public function testRouter(): void
    {
        Assert::same($this->getContainer()->getParameter('kernel.environment'), 'test');
        $command = $this->command('debug:router');
        Assert::same($command->execute([]), 0);
        Assert::string($command->getDisplay())->contains('/health');
    }
}
```

The bridge boots a kernel at Testo priority 100 and creates the HTTP client at 80.
Use `#[\Testo\Lifecycle\BeforeTest]` at the default priority for application setup.
The bridge shuts down the kernel at `AfterTest` priority -100.

With `symfony/messenger` installed, configure the test transport with `in-memory://`.
Inspect envelopes with `$this->messengerTransport('async')->getSent()`. The helper
rejects missing transports and real queues. Application-specific cache clearing and
transport resets belong in your own setup.

## Optional Doctrine schema reset

```php
final class ItemTest extends \SymfonyTesto\WebTestCase
{
    use \SymfonyTesto\RefreshDatabase;

    protected const REBOOT_BETWEEN_REQUESTS = false;

    // Add tests here.
}
```

The opt-in trait requires Doctrine ORM 3, DBAL 4 and a dedicated in-memory
`pdo_sqlite` connection (`DATABASE_URL=sqlite:///:memory:`). It recreates the mapped
schema at priority 60. It rejects file-backed databases and external drivers.
By default the trait reads `EntityManagerInterface` from the test container.
Override `entityManagerForRefresh()` to select another test manager. Keep file-based
SQLite setup, MySQL migrations and destructive integration tests in your project.

## Develop the bridge

```sh
composer install
composer test
cd examples/minimal
composer install
php vendor/bin/symfony-testo init
php vendor/bin/testo run
```

The [minimal example](https://github.com/ichinya/symfony-testo/tree/main/examples/minimal)
installs the local package through a Composer path repository. The main test suite
also exercises optional integrations. CI runs both suites.

## License

Symfony Testo is available under the [BSD 3-Clause License](LICENSE) from version 0.1.1.
