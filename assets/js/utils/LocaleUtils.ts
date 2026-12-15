import HttpClient from '../module/HttpClient';

const COOKIE = 'locale';

/** The languages of the application (env LOCALES), written on <html> by the server. */
export const supportedLocales = (): string[] => JSON.parse(document.documentElement.dataset.locales ?? '[]');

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
 * Switches the language of the site from the top bar: remembers it for the next pages, saves it in the profile of a
 * signed-in user (their saved language wins over the cookie) and reloads, so that the server renders the page in it.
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

    window.location.reload();
}
