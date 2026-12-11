import {defineStore} from 'pinia';
import {computed, ref} from 'vue';

export const useGlobalStore = defineStore('global-store', () => {
    // State
    const init = ref(false);
    const userId = ref(null as string | null);

    // Getters
    const loading = computed(() => !init.value);

    // Actions
    const setInit = (value: boolean): void => {
        init.value = value;
    };

    const setUserId = (value: string | null): void => {
        userId.value = value;
    };

    return {
        // State
        init,
        loading,
        userId,
        // Actions
        setInit,
        setUserId,
    };
});
