<?php

declare(strict_types=1);

namespace App\Application\Shared\MessageHandler\Query;

use App\Application\Shared\Bus\QueryHandlerInterface;
use App\Application\Shared\DTO\TranslationsDTO;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\Shared\Message\Query\GetTranslationsQuery;
use App\Domain\Shared\Exception\EntityNotFoundException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function array_replace;
use function explode;
use function in_array;
use function is_array;

/**
 * The texts of the Vue app: the "web" domain of translations/. A text that is not translated yet comes in the
 * default language, so a screen never shows a key.
 */
final readonly class GetTranslationsHandler implements QueryHandlerInterface
{
    private const string DOMAIN = 'web';

    public function __construct(
        #[Autowire(service: 'translator')]
        private TranslatorBagInterface $translatorBag,
        private SupportedLocales $supportedLocales,
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(GetTranslationsQuery $query): TranslationsDTO
    {
        if (!in_array($query->locale, $this->supportedLocales->all(), true)) {
            throw new EntityNotFoundException($this->translator->trans(id: 'GENERAL.NOT_FOUND', domain: 'validators'));
        }

        $messages = array_replace(
            $this->translatorBag->getCatalogue($this->supportedLocales->default())->all(self::DOMAIN),
            $this->translatorBag->getCatalogue($query->locale)->all(self::DOMAIN),
        );

        return new TranslationsDTO($query->locale, $this->nest($messages));
    }

    /**
     * @param array<string, string> $messages
     *
     * @return array<string, mixed>
     */
    private function nest(array $messages): array
    {
        $nested = [];

        foreach ($messages as $key => $text) {
            $node = &$nested;

            foreach (explode('.', (string) $key) as $part) {
                if (!isset($node[$part]) || !is_array($node[$part])) {
                    $node[$part] = [];
                }

                $node = &$node[$part];
            }

            $node = $text;
            unset($node);
        }

        return $nested;
    }
}
