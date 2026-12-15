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
