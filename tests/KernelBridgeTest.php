<?php

declare(strict_types=1);

namespace SymfonyTesto\Tests;

use Symfony\Component\Messenger\Envelope;
use SymfonyTesto\KernelTestCase;
use SymfonyTesto\Tests\Fixtures\Kernel;
use Testo\Assert;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;

final class KernelBridgeTest extends KernelTestCase
{
    private string $environment;

    #[BeforeTest]
    public function setUp(): void
    {
        $this->environment = $this->getContainer()->getParameter('kernel.environment');
    }

    public function testKernelIsReadyBeforeApplicationHooks(): void
    {
        Assert::instanceOf($this->kernel, Kernel::class);
        Assert::same($this->environment, 'test');
        Assert::false($this->kernel->isDebug());
        Assert::same($this->getContainer()->get('kernel'), $this->kernel);
    }

    public function testCommandUsesTheApplicationKernel(): void
    {
        $command = $this->command('debug:router');
        Assert::same($command->execute(['name' => 'echo']), 0);
        Assert::string($command->getDisplay())->contains('/echo');
    }

    public function testMessagesCanBeInspectedOnANamedTransport(): void
    {
        $transport = $this->messengerTransport('events');
        Assert::count($transport->getSent(), 0);
        $message = new \stdClass();
        $transport->send(new Envelope($message));
        Assert::same($this->messengerTransport('events')->getSent()[0]->getMessage(), $message);
    }

    public function testShutdownResetsServicesAndAllowsAnotherBoot(): void
    {
        $transport = $this->messengerTransport('events');
        $transport->send(new Envelope(new \stdClass()));
        $first = $this->kernel;

        $this->shutdownKernel();
        Assert::count($transport->getSent(), 0);

        $this->bootKernel();
        Assert::notSame($this->kernel, $first);
        Assert::count($this->messengerTransport('events')->getSent(), 0);
    }

    public function testExplicitShutdownCanBeRepeated(): void
    {
        $this->shutdownKernel();
        $this->shutdownKernel();
        Assert::false(isset($this->kernel));
    }

    public function testMissingTransportGivesAnActionableError(): void
    {
        Expect::exception(\LogicException::class)->withMessageContaining('messenger.transport.unknown');
        $this->messengerTransport('unknown');
    }
}
