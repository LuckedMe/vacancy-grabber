import {createApp as createVueApp, defineAsyncComponent, defineComponent} from 'vue';
import dayjs from 'dayjs';
import Cookies from 'js-cookie';
// Vuetify
// import 'vuetify/styles';
import {createVuetify} from 'vuetify';
import {en, ru, uk} from 'vuetify/locale';
import * as vuetifyComponents from 'vuetify/components';
import * as vuetifyDirectives from 'vuetify/directives';
import {aliases, mdi} from 'vuetify/iconsets/mdi-svg';
// app
import {createPinia} from 'pinia';
import HttpClient from '../module/HttpClient';
import RouteGenerator from '../module/RouteGenerator';
import {DEFAULT_LOCALE, i18n, loadLocale} from '../module/VueI18n';
import {useGlobalStore} from '../component/global/store';
import AppHeader from '../component/general/app-header/AppHeader.vue';
import AppAlert from '../component/general/app-alert/AppAlert.vue';
import AppFlash from '../component/general/app-flash/AppFlash.vue';
import AppRecursiveMenu from '../component/general/app-header/AppRecursiveMenu.vue';
import {EventBus, events} from '../module/EventBus';
import {useHeaderStore} from '../component/general/app-header/store';
import CmsPage from '../component/cms-page/CmsPage.vue';
import CmsArticle from '../component/cms-page/CmsArticle.vue';

/** The language of the dates; English when dayjs has no file for the language. */
async function loadDayjsLocale(lang: string): Promise<void> {
    try {
        await import(/* webpackInclude: /\.js$/ */ 'dayjs/locale/' + lang);
        dayjs.locale(lang);
    } catch {
        dayjs.locale('en');
    }
}

/** The month and day names, and the menu of the charts. */
async function loadApexLocale(lang: string): Promise<void> {
    if (lang === 'en') {
        return;
    }

    try {
        const apexLocale = await import(/* webpackInclude: /(uk|ru)\.json$/ */ 'apexcharts-locales/' + lang + '.json');

        (window as unknown as {Apex: object}).Apex = {chart: {defaultLocale: lang, locales: [apexLocale.default ?? apexLocale]}};
    } catch {
        // the charts stay in English
    }
}

export default function createApp(components: object = {}, mount = '#app') {
    const locale = document.querySelector('html')?.getAttribute('lang') as string | null;
    const lang = locale?.split('_')[0] ?? 'en';
    const userId = document.documentElement.dataset.userId || null;

    // load routes and the texts of the language
    Promise
        .all([
            RouteGenerator.loadRoutes(),
            loadLocale(locale ?? DEFAULT_LOCALE),
            loadDayjsLocale(lang),
            loadApexLocale(lang),
        ]).then(() => {
            // the full locale ('uk_UA'): the routes of the web pages are named after it, 'web.vacancy.uk_UA'
            RouteGenerator.setLocale(locale ?? DEFAULT_LOCALE);
            HttpClient.setLocale(locale ?? lang);

            // create vue
            const app = createVueApp(defineComponent({
                components: {...components},

                setup() {
                    const globalStore = useGlobalStore();
                    const headerStore = useHeaderStore();

                    return {globalStore, headerStore};
                },

                created() {
                    this.globalStore.setInit(false);
                    this.globalStore.setUserId(userId);

                    if (userId) {
                        if (Cookies.get('token')) {
                            localStorage.setItem('token', Cookies.get('token'));
                            localStorage.setItem('refreshToken', Cookies.get('refreshToken'));
                            Cookies.remove('token');
                            Cookies.remove('refreshToken');
                        }

                        if (localStorage.getItem('token')) {
                            EventBus.emit(events.LOGIN_SUCCESS, localStorage.getItem('token'));
                        }
                    } else {
                        if (Cookies.get('token')) {
                            Cookies.remove('token');
                            Cookies.remove('refreshToken');
                        }

                        if (localStorage.getItem('token')) {
                            localStorage.removeItem('token');
                        }
                    }

                    //const delay = (ms, value) => new Promise(resolve => setTimeout(() => resolve(value), ms));

                    Promise
                        .all([
                            userId ? this.globalStore.loadMe() : () => null,
                            // delay(400, true),
                        ])
                        // the page opens even when the account details can not be loaded
                        .finally(() => this.globalStore.setInit(true));
                },
            }));

            app.use(createPinia());
            app.use(i18n);
            app.use(createVuetify({
                icons: {
                    defaultSet: 'mdi',
                    aliases,
                    sets: {mdi},
                },
                // theme: {
                //     defaultTheme: 'qiraLightTheme',
                //     themes: {
                //         qiraLightTheme,
                //     },
                // },
                locale: {
                    locale: lang,
                    fallback: 'en',
                    messages: {en, uk, ru},
                },

                components: {
                    ...vuetifyComponents,
                    AppHeader,
                    AppAlert,
                    AppFlash,
                    AppRecursiveMenu,

                    // define CMS components
                    CmsPage,
                    CmsArticle,

                    // define CMS Embed Components as async Components
                    AuthForgotPasswordForm: defineAsyncComponent(() => import('../component/cms-embed/auth-forgot-password-form/AuthForgotPasswordForm.vue')),
                    AuthLoginForm: defineAsyncComponent(() => import('../component/cms-embed/auth-login-form/AuthLoginForm.vue')),
                    AuthProfileForm: defineAsyncComponent(() => import('../component/cms-embed/auth-profile-form/AuthProfileForm.vue')),
                    AuthRegisterForm: defineAsyncComponent(() => import('../component/cms-embed/auth-register-form/AuthRegisterForm.vue')),
                    AuthResetPasswordForm: defineAsyncComponent(() => import('../component/cms-embed/auth-reset-password-form/AuthResetPasswordForm.vue')),
                    ContactUsForm: defineAsyncComponent(() => import('../component/cms-embed/contact-us-form/ContactUsForm.vue')),
                    Faq: defineAsyncComponent(() => import('../component/cms-embed/faq/Faq.vue')),
                    Sitemap: defineAsyncComponent(() => import('../component/cms-embed/sitemap/Sitemap.vue')),
                },

                directives: vuetifyDirectives,
            }));

            app.mount(mount);
        });
}
