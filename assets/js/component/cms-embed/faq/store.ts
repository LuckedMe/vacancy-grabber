import {defineStore} from 'pinia';
import HttpClient from '../../../module/HttpClient';
import Faq from '../../../model/faq/Faq';

export const useFaqStore = defineStore('faq-store', () => {
    // Actions
    // no shared state: a page may show several FAQs, and every block keeps its own
    const load = async (faqId: string): Promise<Faq> => {
        const response = await HttpClient.get('api.cms.faq', {faqId});

        return response.data as Faq;
    };

    return {
        // Actions
        load,
    };
});
