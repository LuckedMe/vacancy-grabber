import {defineStore} from 'pinia';
import {computed, ref} from 'vue';
import HttpClient from '../../../module/HttpClient';
import SuccessResponse from '../../../model/transport-response/SuccessResponse';

export const useRegisterPageStore = defineStore('register-page-store', () => {
    // State
    const isLoading = ref(false);

    // Getters
    const loading = computed(() => isLoading.value);

    // Actions
    const register = async (data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .post('api.auth.register', {}, data)
            .finally(() => isLoading.value = false);
    };

    return {
        loading,
        // Actions
        register,
    };
});
