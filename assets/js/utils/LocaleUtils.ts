import HttpClient from '../module/HttpClient';

const COOKIE = 'locale';

/** The languages of the application (env LOCALES), written on <html> by the server. */
export const supportedLocales = (): string[] => JSON.parse(document.documentElement.dataset.locales ?? '[]');

/** The address prefix of every language, written on <html> by the server: {"en_GB": "", "uk_UA": "/uk-ua", ...}. */
export const localePrefixes = (): Record<string, string> => JSON.parse(document.documentElement.dataset.localePrefixes ?? '{}');

/**
 * The same address in another language: the prefix of the language is swapped, nothing else changes.
 * ('/uk-ua/vacancies', 'uk_UA', 'en_GB') is '/vacancies'; ('/vacancies', 'en_GB', 'ru_UA') is '/ru-ua/vacancies'.
 */
export const swapLocalePrefix = (pathname: string, from: string, to: string, prefixes: Record<string, string> = localePrefixes()): string => {
    const fromPrefix = prefixes[from] ?? '';
    const path = fromPrefix !== '' && (pathname === fromPrefix || pathname.startsWith(fromPrefix + '/'))
        ? pathname.slice(fromPrefix.length)
        : pathname;

    // the home of a language is its prefix alone: '/uk-ua', not '/uk-ua/'
    return (prefixes[to] ?? '') + (path === '/' ? '' : path) || '/';
};

/** The name of a language in that language: "uk_UA" is "Українська". */
export const localeName = (locale: string): string => {
    const language = locale.split('_')[0];
    const name = new Intl.DisplayNames([language], {type: 'language'}).of(language) ?? locale;

    return name.charAt(0).toLocaleUpperCase(language) + name.slice(1);
};

/** Tells the server which language to render the next pages in, also after signing out. */
export const rememberLocale = (locale: string): void => {
    document.cookie = `${COOKIE}=${encodeURIComponent(locale)}; path=/; max-age=31536000; SameSite=Lax`;
};

/** The language the page was rendered in, e.g. "uk_UA". */
export const currentLocale = (): string => document.documentElement.getAttribute('lang') ?? '';

/**
 * Opens the page that is open in another language: the same address with the prefix of that language, the query and the
 * hash kept. An address without a prefix (an error page, say) is only reloaded.
 */
export const openInLocale = (locale: string): void => {
    const {pathname, search, hash} = window.location;
    const path = swapLocalePrefix(pathname, currentLocale(), locale);

    if (path === pathname) {
        window.location.reload();
        return;
    }

    window.location.assign(path + search + hash);
};

/**
 * Switches the language of the site from the top bar: remembers it for the next pages, saves it in the profile of a
 * signed-in user (their saved language wins over the cookie) and opens the page in it: the address names the language.
 */
export async function switchLocale(locale: string): Promise<void> {
    rememberLocale(locale);

    if (document.documentElement.dataset.userId) {
        try {
            await HttpClient.put('api.profile.locale', {}, {locale});
        } catch {
            // the cookie still changes the language of this browser
        }
    }

    openInLocale(locale);
}
