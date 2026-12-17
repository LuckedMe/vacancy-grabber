import {defineStore} from 'pinia';
import {
    mdiAccount,
    mdiAccountArrowLeft,
    mdiAccountArrowRight,
    mdiAccountPlus,
    mdiHomeOutline,
    mdiBookOpenPageVariantOutline,
    mdiEmailPlusOutline,
    mdiMonitorDashboard,
    mdiPlaylistEdit,
    mdiSourcePull,
    mdiBookmarkOutline,
    mdiSend,
    mdiOfficeBuildingOutline,
    mdiNoteTextOutline,
    mdiSitemapOutline,
} from '@mdi/js';

export const useHeaderStore = defineStore('header-store', () => {

    const iconsMap: Record<string, string> = {
        'mdi-account': mdiAccount,
        'mdi-account-arrow-left': mdiAccountArrowLeft,
        'mdi-account-arrow-right': mdiAccountArrowRight,
        'mdi-account-plus': mdiAccountPlus,
        'mdi-home-outline': mdiHomeOutline,
        'mdi-book-open-page-variant-Outline': mdiBookOpenPageVariantOutline,
        'mdi-email-plus-outline': mdiEmailPlusOutline,
        'mdi-monitor-dashboard': mdiMonitorDashboard,
        'mdi-source-pull': mdiSourcePull,
        'mdi-play-list-edit': mdiPlaylistEdit,
        'mdi-bookmark-outline': mdiBookmarkOutline,
        'mdi-send': mdiSend,
        'mdi-office-building-outline': mdiOfficeBuildingOutline,
        'mdi-note-text-outline': mdiNoteTextOutline,
        'mdi-sitemap-outline': mdiSitemapOutline,
    };

    const getIcon = (icon: string) => iconsMap[icon] || null;

    return {
        getIcon,
    };
});
