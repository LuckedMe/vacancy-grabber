<?php

declare(strict_types=1);

namespace App\Tests\Support\Fake;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function array_walk_recursive;
use function json_encode;
use function parse_url;
use function preg_match;
use function str_ends_with;
use function strlen;
use function substr;

use const PHP_URL_PATH;

/**
 * Answers the login, site, sitemap, page and FAQ requests of the CMS client. Titles asked for in another language than
 * English end in its locale, as if the editors had translated them.
 */
final class FakeCmsHttpClient extends MockHttpClient
{
    private const string BASE_URI = 'https://cms.test/';

    /**
     * CMS pages by slug, as the CMS API returns them.
     */
    private const array PAGES = [
        'contact-us' => [
            'id'      => '1',
            'slug'    => 'contact-us',
            'type'    => 'page',
            'title'   => 'Contact us',
            'content' => '<contact-us-form></contact-us-form>',
        ],
        // without the form on purpose: the login screen must work whatever the editors write
        'auth-login' => [
            'id'      => '2',
            'slug'    => 'auth-login',
            'type'    => 'page',
            'title'   => 'Log in',
            'content' => '<p>Text of the login page</p>',
        ],
        'auth-forgot-password' => [
            'id'      => '3',
            'slug'    => 'auth-forgot-password',
            'type'    => 'page',
            'title'   => 'Forgot password',
            'content' => '<p>Text of the forgot password page</p>',
        ],
        'auth-reset-password' => [
            'id'      => '4',
            'slug'    => 'auth-reset-password',
            'type'    => 'page',
            'title'   => 'New password',
            'content' => '<p>Text of the reset password page</p>',
        ],
        'auth-register' => [
            'id'      => '5',
            'slug'    => 'auth-register',
            'type'    => 'page',
            'title'   => 'Sign up',
            'content' => '<p>Text of the sign-up page</p>',
        ],
        'auth-profile' => [
            'id'      => '6',
            'slug'    => 'auth-profile',
            'type'    => 'page',
            'title'   => 'Profile',
            'content' => '<p>Text of the profile page</p>',
        ],
    ];

    /**
     * FAQs by slug, as the CMS API returns them.
     */
    private const array FAQS = [
        'general' => [
            'title' => 'Questions',
            'items' => [
                ['title' => 'Is it free?', 'content' => '<p>Yes.</p>'],
                ['title' => 'Which sites?', 'content' => '<p>Djinni and DOU.</p>'],
            ],
        ],
    ];

    /**
     * The tree sitemap, as the CMS API returns it: no titles, those come from the list of pages.
     */
    private const array SITEMAP = [
        ['id' => '10', 'slug' => 'about-us', 'indexed' => true, 'children' => [
            ['id' => '1', 'slug' => 'contact-us', 'indexed' => true],
        ]],
        ['id' => '11', 'slug' => 'secret-page', 'indexed' => false],
    ];

    /**
     * The list of pages of the site, as the CMS API returns it.
     */
    private const array PAGE_LIST = [
        ['id' => '10', 'slug' => 'about-us', 'type' => 'page', 'title' => 'About us'],
        ['id' => '1', 'slug' => 'contact-us', 'type' => 'page', 'title' => 'Contact us'],
        ['id' => '11', 'slug' => 'secret-page', 'type' => 'page', 'title' => 'Secret'],
    ];

    /**
     * The main navigation of the site, as the CMS API returns it.
     */
    private const array MAIN_NAVIGATION = [
        ['title' => 'Contact us', 'link' => ['type' => 'page', 'slug' => 'contact-us']],
        ['title' => 'More', 'link' => ['type' => 'none'], 'children' => [
            ['title' => 'About us', 'link' => ['type' => 'page', 'slug' => 'about-us']],
            ['title' => 'Sitemap', 'link' => ['type' => 'page', 'slug' => 'sitemap']],
            ['title' => 'Djinni', 'link' => ['type' => 'link', 'url' => 'https://djinni.co/jobs/']],
        ]],
        // a link typed into the CMS: an address of the app, one that is already in a language, and one with no language
        ['title' => 'Vacancies', 'link' => ['type' => 'link', 'url' => '/vacancies?status=1']],
        ['title' => 'Notes', 'link' => ['type' => 'link', 'url' => '/ru-ua/notes']],
        ['title' => 'Docs', 'link' => ['type' => 'link', 'url' => '/api/doc']],
        ['title' => 'Start', 'link' => ['type' => 'link', 'url' => '/']],
    ];

    public function __construct()
    {
        parent::__construct(
            static function (string $method, string $url, array $options): MockResponse {
                $locale = substr((string) ($options['normalized_headers']['accept-language'][0] ?? ''), strlen('Accept-Language: '));
                // the real base URIs from the config are kept, so only the end of the path is matched
                $path = (string) parse_url($url, PHP_URL_PATH);

                return match (true) {
                    str_ends_with($path, '/login')                    => self::json(['token' => 't', 'refresh_token' => 'r', 'refresh_token_expiration' => 2000000000]),
                    $method === 'POST'                                => self::json([], 201),
                    str_ends_with($path, '/sitemap')                  => self::json(['items' => self::SITEMAP]),
                    str_ends_with($path, '/pages')                    => self::json(['items' => self::translate(self::PAGE_LIST, $locale), 'meta' => ['paginator' => ['page' => 1, 'per_page' => 100, 'total' => 3]]]),
                    (bool) preg_match('#/pages/([^/]+)$#', $path, $m) => isset(self::PAGES[$m[1]]) ? self::json(self::translate(self::PAGES[$m[1]], $locale)) : self::notFound(),
                    str_ends_with($path, '/faqs/broken')              => self::json(['message' => 'secret detail'], 500),
                    (bool) preg_match('#/faqs/([^/]+)$#', $path, $m)  => isset(self::FAQS[$m[1]]) ? self::json(self::translate(self::FAQS[$m[1]], $locale)) : self::notFound(),
                    str_ends_with($path, '/')                         => self::json(['domain' => 'vacancy-grabber.test', 'title' => 'Vacancy Grabber', 'homepage' => 'home', 'main_navigation' => self::translate(self::MAIN_NAVIGATION, $locale)]),
                    default                                           => self::notFound(),
                };
            },
            self::BASE_URI,
        );
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private static function translate(array $data, string $locale): array
    {
        if ($locale !== '' && $locale !== 'en_GB') {
            array_walk_recursive($data, static function (mixed &$value, int|string $key) use ($locale): void {
                if ($key === 'title') {
                    $value .= "-{$locale}";
                }
            });
        }

        return $data;
    }

    private static function json(array $data, int $code = 200): MockResponse
    {
        return new MockResponse((string) json_encode($data), ['http_code' => $code]);
    }

    private static function notFound(): MockResponse
    {
        return self::json(['message' => 'Not Found'], 404);
    }
}
