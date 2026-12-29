<?php

declare(strict_types=1);

namespace SymfonyTesto;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;

abstract class KernelTestCase
{
    protected KernelInterface $kernel;

    protected function createKernel(): KernelInterface
    {
        $class = $_SERVER['KERNEL_CLASS'] ?? $_ENV['KERNEL_CLASS'] ?? (getenv('KERNEL_CLASS') ?: 'App\\Kernel');
        if (!is_string($class) || !is_a($class, KernelInterface::class, true)) {
            throw new \LogicException('Set KERNEL_CLASS to a Symfony kernel class or override createKernel().');
        }

        $debug = $_SERVER['APP_DEBUG'] ?? $_ENV['APP_DEBUG'] ?? true;

        return new $class('test', filter_var($debug, FILTER_VALIDATE_BOOL));
    }

    #[BeforeTest(priority: 100)]
    final public function bootKernel(): void
    {
        if (isset($this->kernel)) {
            throw new \LogicException('The test kernel is already running.');
        }

        $kernel = $this->createKernel();
        try {
            $kernel->boot();
        } catch (\Throwable $error) {
            $kernel->shutdown();
            throw $error;
        }

        $this->kernel = $kernel;
    }

    final protected function getContainer(): ContainerInterface
    {
        $container = $this->kernel->getContainer();
        if (!$container->has('test.service_container')) {
            throw new \LogicException('Enable framework.test in the Symfony test environment.');
        }

        return $container->get('test.service_container');
    }

    final protected function command(string $name): CommandTester
    {
        $application = new Application($this->kernel);

        return new CommandTester($application->find($name));
    }

    final protected function messengerTransport(string $name = 'async'): InMemoryTransport
    {
        $container = $this->getContainer();
        $id = 'messenger.transport.'.$name;
        $transport = $container->has($id) ? $container->get($id) : null;
        if (!$transport instanceof InMemoryTransport) {
            throw new \LogicException(sprintf('Configure "%s" with in-memory:// in the test environment.', $id));
        }

        return $transport;
    }

    #[AfterTest(priority: -100)]
    final public function shutdownKernel(): void
    {
        if (!isset($this->kernel)) {
            return;
        }

        $kernel = $this->kernel;
        unset($this->kernel);
        try {
            $container = $kernel->getContainer();
        } catch (\LogicException) {
            // The test may have shut the kernel down explicitly.
            return;
        }

        try {
            if ($container->has('services_resetter')) {
                // Symfony only resets services that have been instantiated.
                $container->get('services_resetter');
            }
            if ($container->has('test.service_container')) {
                $testContainer = $container->get('test.service_container');
                if (method_exists($testContainer, 'resetState')) {
                    $testContainer->resetState();
                }
            }
        } finally {
            $kernel->shutdown();
            // Older kernels detach the container without resetting it.
            if ($container instanceof Container && $container->initialized('kernel')) {
                $container->reset();
            }
        }
    }
}
