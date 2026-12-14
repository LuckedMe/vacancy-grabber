import {defineStore} from 'pinia';
import {computed, ref} from 'vue';
import HttpClient from '../../../module/HttpClient';
import SuccessResponse from '../../../model/transport-response/SuccessResponse';

export const useCompanyNotesStore = defineStore('company-notes-store', () => {
    const isLoading = ref(false);
    const loading = computed(() => isLoading.value);

    const loadCompanyNoteCollection = async (companyId: string, params: object | undefined = {}): Promise<SuccessResponse> => {
        // the list shows its own progress, so this leaves the store's flag alone
        return HttpClient.get('api.vacancy.company_note.collection', {...{id: companyId}, ...params ?? {}});
    };

    const loadCompanyNoteDetails = async (companyId: string, noteId: string): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .get('api.vacancy.company_note.details', {id: companyId, noteId})
            .finally(() => isLoading.value = false);
    };

    const createCompanyNote = async (companyId: string, data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .post('api.vacancy.company_note.post', {id: companyId}, data)
            .finally(() => isLoading.value = false);
    };

    const updateCompanyNote = async (companyId: string, noteId: string, data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .put('api.vacancy.company_note.put', {id: companyId, noteId}, data)
            .finally(() => isLoading.value = false);
    };

    const patchCompanyNote = async (companyId: string, noteId: string, data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .patch('api.vacancy.company_note.patch', {id: companyId, noteId}, data)
            .finally(() => isLoading.value = false);
    };

    const deleteCompanyNote = async (companyId: string, noteId: string): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .delete('api.vacancy.company_note.delete', {id: companyId, noteId})
            .finally(() => isLoading.value = false);
    };

    return {
        loading,
        loadCompanyNoteCollection,
        loadCompanyNoteDetails,
        createCompanyNote,
        updateCompanyNote,
        patchCompanyNote,
        deleteCompanyNote,
    };
});
