import {translate} from './VueI18n';
import Axios, {AxiosRequestConfig} from 'axios';
import {EventBus, events} from './EventBus';
import RouteGenerator from './RouteGenerator';
import RouteParams from '../types/RouteParams';
import ErrorResponse from '../model/transport-response/ErrorResponse';
import SuccessResponse from '../model/transport-response/SuccessResponse';
import {ServerValidationErrorInterface} from '../types/ValidationErrorTypes';
// import {throttleAdapterEnhancer} from 'axios-extensions';

const HTTP_BAD_REQUEST = 400;
const HTTP_UNAUTHORIZED = 401;

// the language of the page, which the address names: <html lang="uk_UA">
let currentLocale = document.documentElement.lang || 'en_GB';

const HttpClient = Axios.create({
    baseURL: '/',
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'Cache-Control': 'no-cache, no-store, must-revalidate',
        'Pragma': 'no-cache',
        'Expires': '0',
    },
    timeout: 30000,
    // adapter: throttleAdapterEnhancer(cacheAdapterEnhancer(Axios.defaults.adapter)),
    // adapter: throttleAdapterEnhancer(Axios.defaults.adapter as AxiosAdapter),
});

// an API call answers in the language of the page, not of the browser or of the saved profile
HttpClient.defaults.headers.common['X-Locale'] = currentLocale;

EventBus.on(events.LOGIN_SUCCESS, function (token) {
    HttpClient.defaults.headers.common['Authorization'] = 'Bearer ' + token;
});

EventBus.on(events.LOGOUT_SUCCESS, function () {
    EventBus.emit(events.LOGIN_REQUIRED);
});

EventBus.on(events.LOGIN_REQUIRED, function () {
    delete HttpClient.defaults.headers.common['Authorization'];
    localStorage.removeItem('token');
    localStorage.removeItem('refreshToken');
    window.location.href = RouteGenerator.generate('web.auth.logout', {}, true);
});

EventBus.on(events.LOCALE_CHANGE, function (locale) {
    currentLocale = locale as string;
    HttpClient.defaults.headers.common['X-Locale'] = currentLocale;
});

HttpClient.interceptors.response.use(response => {
    return new SuccessResponse(response);
}, error => {
    if (error.response
        && error.response.status === HTTP_UNAUTHORIZED
        && error.request.responseURL !== RouteGenerator.generate('api.auth.login', {}, true)
    ) {
        EventBus.emit(events.LOGIN_REQUIRED);
    }

    const data = error.response.data as ServerValidationErrorInterface;

    console.error('HttpClient.interceptors.response: Bad request', data);
    throw new ErrorResponse(
        data.code || HTTP_BAD_REQUEST,
        data.message ?? translate('ERROR.BAD_REQUEST'),
        data.errors,
    );
});

export default {
    setLocale(locale: string) {
        currentLocale = locale;
        HttpClient.defaults.headers.common['X-Locale'] = locale;
    },

    hasAuthorization(): boolean {
        return !!HttpClient.defaults.headers.common['Authorization'];
    },

    get(routeName: string, routeParams: RouteParams = {}): Promise<SuccessResponse> {
        return HttpClient.get(RouteGenerator.generate(routeName, routeParams), {
            headers: {
                'Accept-Language': currentLocale,
            },
        } as AxiosRequestConfig);
    },

    post(routeName: string, routeParams: RouteParams = {}, data: object = {}): Promise<SuccessResponse> {
        return HttpClient.post(RouteGenerator.generate(routeName, routeParams), data, {
            headers: {
                'Accept-Language': currentLocale,
            },
        } as AxiosRequestConfig);
    },

    put(routeName: string, routeParams: RouteParams = {}, data: object = {}): Promise<SuccessResponse> {
        return HttpClient.put(RouteGenerator.generate(routeName, routeParams), data, {
            headers: {
                'Accept-Language': currentLocale,
            },
        } as AxiosRequestConfig);
    },

    delete(routeName: string, routeParams: RouteParams = {}): Promise<SuccessResponse> {
        return HttpClient.delete(RouteGenerator.generate(routeName, routeParams), {
            headers: {
                'Accept-Language': currentLocale,
            },
        } as AxiosRequestConfig);
    },

    patch(routeName: string, routeParams: RouteParams = {}, data: object = {}): Promise<SuccessResponse> {
        return HttpClient.patch(RouteGenerator.generate(routeName, routeParams), data, {
            headers: {
                'Accept-Language': currentLocale,
            },
        } as AxiosRequestConfig);
    },
};
