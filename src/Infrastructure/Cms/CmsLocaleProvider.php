<?php

declare(strict_types=1);

namespace App\Infrastructure\Cms;

use LuckedMe\CmsClientBundle\Locale\LocaleProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * CMS pages and menus are asked for in the language of the request.
 */
#[AsAlias(LocaleProviderInterface::class)]
final readonly class CmsLocaleProvider implements LocaleProviderInterface
{
    public function __construct(private LocaleSwitcher $localeSwitcher)
    {
    }

    public function getLocale(): string
    {
        return $this->localeSwitcher->getLocale();
    }
}
