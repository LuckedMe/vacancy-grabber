<?php

declare(strict_types=1);

namespace App\Tests\Support\Helper;

use Codeception\Exception\ModuleException;
use Codeception\Module;
use Codeception\Module\REST;
use Codeception\TestInterface;
use Symfony\Component\BrowserKit\Cookie;

class Api extends Module
{
    /**
     * @throws ModuleException
     */
    public function _before(TestInterface $test): void
    {
        /** @var REST $rest */
        $rest = $this->getModule('REST');
        $rest->haveHttpHeader('Content-Type', 'application/json');
        $rest->haveHttpHeader('Accept', 'application/json');
        $rest->haveHttpHeader('Accept-Language', 'en_GB');
    }

    /** Sends a cookie with the following requests, as a browser would. */
    public function haveCookie(string $name, string $value): void
    {
        /** @var REST $rest */
        $rest = $this->getModule('REST');
        $rest->client->getCookieJar()->set(new Cookie($name, $value));
    }

    //    /**
    //     * @param array<mixed> $settings
    //     */
    //    public function _beforeSuite(array $settings = []): void
    //    {
    //        parent::_beforeSuite($settings);
    //
    //        TestMailer::start();
    //
    //        TestTransport::initialize();
    //        TestTransport::enableMessagesCollection();
    //        TestBus::enableMessagesCollection();
    //        TestTransport::disableResetOnKernelShutdown();
    //    }
    //
    //    public function _afterSuite(): void
    //    {
    //        parent::_afterSuite();
    //
    //        TestMailer::stop();
    //
    //        TestTransport::disableMessagesCollection();
    //        TestBus::disableMessagesCollection();
    //        TestTransport::resetAll();
    //        TestBus::resetAll();
    //        TestTransport::enableResetOnKernelShutdown();
    //    }
}
