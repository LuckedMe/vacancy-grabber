const SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

export interface Turnstile {
    render(element: HTMLElement, options: {
        sitekey: string,
        callback: (token: string) => void,
        'expired-callback': () => void,
    }): string;

    reset(widgetId: string): void;
}

declare global {
    interface Window {
        turnstile?: Turnstile;
    }
}

export const loadTurnstile = (): Promise<Turnstile> => new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = SCRIPT_URL;
    script.async = true;
    script.onload = () => window.turnstile ? resolve(window.turnstile) : reject(new Error('Turnstile is not available'));
    script.onerror = () => reject(new Error('Turnstile could not be loaded'));
    document.head.appendChild(script);
});
