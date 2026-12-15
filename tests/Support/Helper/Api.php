<?php

declare(strict_types=1);

namespace App\Tests\Support\Helper;

use Codeception\Exception\ModuleException;
use Codeception\Module;
use Codeception\Module\REST;
use Codeception\TestInterface;
use Symfony\Component\BrowserKit\Cookie;

use function array_filter;
use function array_values;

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

    /** Forgets every cookie, as a browser that was never here. */
    public function forgetCookies(): void
    {
        /** @var REST $rest */
        $rest = $this->getModule('REST');
        $rest->client->getCookieJar()->clear();
    }

    /** The values of the `Set-Cookie` headers the last response carried for the cookie. */
    public function grabSetCookies(string $name): array
    {
        /** @var REST $rest */
        $rest = $this->getModule('REST');

        return array_values(array_filter(
            $rest->client->getInternalResponse()->getHeaders()['set-cookie'] ?? [],
            static fn (string $header): bool => str_starts_with($header, $name . '='),
        ));
    }

    /**
     * Saves the Sonata edit form on the current page, changing the given fields.
     *
     * @param array<string, string> $changes field name => value
     */
    public function submitAdminForm(array $changes): void
    {
        /** @var REST $rest */
        $rest = $this->getModule('REST');
        $form = $rest->client->getCrawler()->filter('button[name="btn_update_and_list"]')->form();

        foreach (array_keys($form->getValues()) as $name) {
            foreach ($changes as $field => $value) {
                if (str_ends_with($name, "[{$field}]")) {
                    $form[$name] = $value;
                    unset($changes[$field]);
                }
            }
        }

        $this->assertSame([], $changes, 'fields that are not in the form');
        $rest->client->submit($form);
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
