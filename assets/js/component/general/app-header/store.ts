import {defineStore} from 'pinia';
import {mdiAccount, mdiAccountArrowLeft, mdiAccountArrowRight, mdiAccountPlus, mdiEmailArrowLeft} from '@mdi/js';

export const useHeaderStore = defineStore('header-store', () => {

    const iconsMap: Record<string, string> = {
        'mdi-account': mdiAccount,
        'mdi-account-arrow-left': mdiAccountArrowLeft,
        'mdi-account-arrow-right': mdiAccountArrowRight,
        'mdi-account-plus': mdiAccountPlus,
        'mdi-email-arrow-left': mdiEmailArrowLeft,
    };

    const getIcon = (icon: string) => iconsMap[icon] || null;

    return {
        getIcon,
    };
});
