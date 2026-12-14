import {defineStore} from 'pinia';
import Paginator from '../../model/transport-response/Paginator';
import HttpClient from '../../module/HttpClient';
import SuccessResponse from '../../model/transport-response/SuccessResponse';
import VacancyInfoFilters from '../../model/vacancy/VacancyInfoFilters';
import ErrorValidation from '../../model/transport-response/ErrorValidation';
import VacancyInfo from '../../model/vacancy/VacancyInfo';
import {computed, ref} from 'vue';

export const useVacancyPageStore = defineStore('vacancy-page-store', () => {
    // State
    const isLoading = ref(false);
    const items = ref<VacancyInfo[]>([] as VacancyInfo[]); // original loaded items
    const filters = ref<VacancyInfoFilters>(new VacancyInfoFilters());
    const errors = ref<ErrorValidation>(new ErrorValidation());
    const paginator = ref<Paginator>(new Paginator());
    const availableSortBy = ref<string[]>([] as string[]);
    const availableFilters = ref({
        source: [] as { id: string, name: string } | [] | null,
        company: [] as { id: string, name: string } | [] | null,
        status: [] as { value: string, name: string } | [] | null,
    });
    const appliedFilters = ref<object>({});

    // Getters
    const loading = computed(() => isLoading.value);
    const hasSortBy = computed(() => (name: string): boolean => availableSortBy.value.includes(name as string));

    // Actions

    const create = async (data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .post('api.vacancy.post', {}, data)
            .finally(() => isLoading.value = false);
    };

    const createDetails = async (vacancyId: string, data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .post('api.vacancy.details.post', {id: vacancyId}, data)
            .finally(() => isLoading.value = false);
    };

    const update = async (vacancyId: string, data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .put('api.vacancy.put', {id: vacancyId}, data)
            .finally(() => isLoading.value = false);
    };

    const loadDetails = async (vacancyId: string): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .get('api.vacancy.details', {id: vacancyId})
            .finally(() => isLoading.value = false);
    };

    const loadCollection = async (): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .get('api.vacancy.collection', filters.value.normalizeUrlParams())
            .finally(() => isLoading.value = false);
    };

    const patch = async (vacancyId: string, data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .patch('api.vacancy.patch', {id: vacancyId}, data)
            .finally(() => isLoading.value = false);
    };

    const deleteItem = async (vacancyId: string): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .delete('api.vacancy.delete', {id: vacancyId})
            .finally(() => isLoading.value = false);
    };

    const loadVacancyNoteCollection = async (vacancyId: string, params: object | undefined = {}): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .get('api.vacancy.note.collection', {...{id: vacancyId}, ...params ?? {}})
            .finally(() => isLoading.value = false);
    };

    const loadNoteDetails = async (vacancyId: string, noteId: string): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .get('api.vacancy.note.details', {id: vacancyId, noteId})
            .finally(() => isLoading.value = false);
    };

    const createNote = async (vacancyId: string, data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .post('api.vacancy.note.post', {id: vacancyId}, data)
            .finally(() => isLoading.value = false);
    };

    const updateNote = async (vacancyId: string, noteId: string, data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .put('api.vacancy.note.put', {id: vacancyId, noteId}, data)
            .finally(() => isLoading.value = false);
    };

    const patchNote = async (vacancyId: string, noteId: string, data: object): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .patch('api.vacancy.note.patch', {id: vacancyId, noteId}, data)
            .finally(() => isLoading.value = false);
    };

    const deleteNote = async (vacancyId: string, noteId: string): Promise<SuccessResponse> => {
        isLoading.value = true;
        return HttpClient
            .delete('api.vacancy.note.delete', {id: vacancyId, noteId})
            .finally(() => isLoading.value = false);
    };

    const loadCompanyNoteCollection = async (companyId: string, params: object | undefined = {}): Promise<SuccessResponse> => {
        // the list shows its own progress: the store's flag would put the whole vacancy table into loading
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
        items,
        filters,
        errors,
        paginator,
        availableSortBy,
        availableFilters,
        appliedFilters,
        hasSortBy,
        // Actions
        create,
        createDetails,
        update,
        loadDetails,
        loadCollection,
        patch,
        deleteItem,
        loadVacancyNoteCollection,
        loadNoteDetails,
        createNote,
        updateNote,
        patchNote,
        deleteNote,
        loadCompanyNoteCollection,
        loadCompanyNoteDetails,
        createCompanyNote,
        updateCompanyNote,
        patchCompanyNote,
        deleteCompanyNote,
    };
});
