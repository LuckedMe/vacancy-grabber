import {defineStore} from 'pinia';
import {computed, ref} from 'vue';
import HttpClient from '../../module/HttpClient';
import SuccessResponse from '../../model/transport-response/SuccessResponse';

export const useContactUsPageStore = defineStore('contact-us-page-store', () => {
    // State
    const isLoading = ref(false);

    // Getters
    const loading = computed(() => isLoading.value);

    // Actions
    const send = async (data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .post('api.contact_us', {}, data)
            .finally(() => isLoading.value = false);
    };

    return {
        loading,
        // Actions
        send,
    };
});
