import {defineStore} from 'pinia';
import HttpClient from '../../../module/HttpClient';
import Sitemap from '../../../model/sitemap/Sitemap';

export const useSitemapStore = defineStore('sitemap-store', () => {
    // Actions
    const load = async (): Promise<Sitemap> => {
        const response = await HttpClient.get('api.cms.sitemap');

        return response.data as Sitemap;
    };

    return {
        // Actions
        load,
    };
});
