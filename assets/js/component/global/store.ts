import {defineStore} from 'pinia';
import {computed, ref} from 'vue';
import HttpClient from '../../module/HttpClient';
import { processApiResponse} from '../../module/HandleApiResponse';
import ErrorValidation from '../../model/transport-response/ErrorValidation';
import Me from '../../model/user/Me';
import MeFactory from '../../model-factory/user/MeFactory';

export const useGlobalStore = defineStore('global-store', () => {
    // State
    const init = ref(false);
    const userId = ref(null as string | null);
    const me = ref(null as Me | null);

    // Getters
    const loading = computed(() => !init.value);

    // Actions
    const setInit = (value: boolean): void => {
        init.value = value;
    };

    const setUserId = (value: string | null): void => {
        userId.value = value;
    };

    const loadMe = async () => {
        return await processApiResponse(
            HttpClient.get('api.auth.me'), new ErrorValidation(), new MeFactory(),
        )
            .then((data: Me) => me.value = data);
    };

    return {
        // State
        init,
        loading,
        userId,
        me,
        // Actions
        setInit,
        setUserId,
        loadMe,
    };
});
