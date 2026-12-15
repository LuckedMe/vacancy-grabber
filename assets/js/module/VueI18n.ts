import {createI18n} from 'vue-i18n';

/**
 * Plural form of Ukrainian and Russian: "one | few | many" is 1 день, 2 дні, 5 днів (21 день, 22 дні, 25 днів).
 * With two forms ("one | other") only 1, 21, 31 ... take the first one.
 */
const slavicPlural = (choice: number, choicesLength: number): number => {
    const count = Math.abs(Math.trunc(choice));
    const lastDigit = count % 10;
    const lastTwoDigits = count % 100;

    if (lastDigit === 1 && lastTwoDigits !== 11) {
        return 0;
    }

    if (choicesLength === 2) {
        return 1;
    }

    return lastDigit >= 2 && lastDigit <= 4 && (lastTwoDigits < 12 || lastTwoDigits > 14) ? 1 : 2;
};

export const DEFAULT_LOCALE = 'en_GB';

export const i18n = createI18n({
    legacy: false,
    locale: DEFAULT_LOCALE,
    fallbackLocale: DEFAULT_LOCALE,
    globalInjection: true,
    // a key that is not translated shows itself, which is no reason to fill the console
    missingWarn: false,
    fallbackWarn: false,
    messages: {},
    pluralRules: {
        uk_UA: slavicPlural,
        ru_UA: slavicPlural,
    },
});

const REQUEST_TIMEOUT = 5000;
const storageKey = (locale: string): string => `translations.${locale}`;

/** The texts the server put into the page (<script id="web-translations">), if they are for this language. */
const readInlineMessages = (locale: string): Record<string, unknown> | null => {
    try {
        const data = JSON.parse(document.getElementById('web-translations')?.textContent ?? 'null');

        return data?.locale === locale && data.messages ? data.messages : null;
    } catch {
        return null;
    }
};

const fetchMessages = async (locale: string): Promise<Record<string, unknown>> => {
    const response = await fetch(`/api/translations/${encodeURIComponent(locale)}`, {
        headers: {Accept: 'application/json'},
        signal: AbortSignal.timeout(REQUEST_TIMEOUT),
    });

    if (!response.ok) {
        throw new Error(`Translations of ${locale}: HTTP ${response.status}`);
    }

    return (await response.json()).messages;
};

/**
 * Makes a language the language of the app: its texts come with the page, else from the server.
 * It never rejects: when the server does not answer, the last copy that worked is used, and without one the
 * screens show the keys, but they open.
 */
export async function loadLocale(locale: string): Promise<void> {
    let messages: Record<string, unknown> | null = readInlineMessages(locale);

    // the page carries the texts of its language: nothing to wait for, and no old copy
    if (messages) {
        i18n.global.setLocaleMessage(locale, messages);
        i18n.global.locale.value = locale;
        return;
    }

    try {
        messages = await fetchMessages(locale);
        localStorage.setItem(storageKey(locale), JSON.stringify(messages));
    } catch (error) {
        console.error('The translations could not be loaded, using the last copy', error);

        try {
            messages = JSON.parse(localStorage.getItem(storageKey(locale)) ?? 'null');
        } catch {
            messages = null;
        }
    }

    i18n.global.setLocaleMessage(locale, messages ?? {});
    i18n.global.locale.value = locale;
}

export const translate = (key: string): string => {
    if (!key) {
        return '';
    }
    return i18n.global.t(key);
};
