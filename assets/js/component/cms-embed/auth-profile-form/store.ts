import {defineStore} from 'pinia';
import {computed, ref} from 'vue';
import HttpClient from '../../../module/HttpClient';
import SuccessResponse from '../../../model/transport-response/SuccessResponse';

export const useProfilePageStore = defineStore('profile-page-store', () => {
    // State
    const isLoading = ref(false);

    // Getters
    const loading = computed(() => isLoading.value);

    // Actions
    const load = async (): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .get('api.profile.get')
            .finally(() => isLoading.value = false);
    };

    const update = async (data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .put('api.profile.update', {}, data)
            .finally(() => isLoading.value = false);
    };

    const createTelegramLink = async (): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .post('api.profile.telegram_link')
            .finally(() => isLoading.value = false);
    };

    return {
        loading,
        // Actions
        load,
        update,
        createTelegramLink,
    };
});
