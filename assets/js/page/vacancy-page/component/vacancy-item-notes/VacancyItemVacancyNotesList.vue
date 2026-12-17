<template>
    <v-data-table-server
        v-model:page="filters.page as number"
        v-model:items-per-page="filters.perPage as number"
        v-model:items-length="paginator.total as number"
        v-model:sort-by="tableSortBy"
        :loading="loading"
        :must-sort="true"
        :multi-sort="false"
        :headers="headers"
        :items="items"
        :items-per-page-options="itemsPerPageOptions"
        :mobile="xs"
        :cell-props="cellProps"
        class="hide-items-per-page-options notes-table"
        @update:options="onTableOptionsUpdated"
    >
        <template #item.notedAt="{ item: entry }">
            {{ formatDateTime(entry.notedAt) }}
        </template>

        <template #item.description="{ item: entry }">
            <v-confirm-edit
                v-if="entry.edit"
                v-model="entry.description"
                hide-actions
            >
                <template #default="{ model: proxyModel, save, cancel, isPristine }">
                    <v-textarea
                        v-model="proxyModel.value"
                        :loading="loading"
                        :clearable="false"
                        :autofocus="true"
                        :label="t('COMMON.NOTE')"
                        type="text"
                    ></v-textarea>

                    <v-card-actions>
                        <v-btn
                            color="error"
                            :text="t('COMMON.CANCEL')"
                            @click="cancel; entry.edit=false;"
                        ></v-btn>
                        <v-spacer></v-spacer>

                        <v-btn
                            color="primary"
                            :disabled="isPristine"
                            :text="t('COMMON.OK')"
                            @click="onClickSaveNote(entry, proxyModel.value)"
                        ></v-btn>
                    </v-card-actions>
                </template>
            </v-confirm-edit>

            <v-row v-else>
                <app-html :html="entry.description"></app-html>
            </v-row>
        </template>

        <template #item.actions="{ item: entry, index }">
            <v-card-actions>
                <div class="d-flex ga-2">
                    <v-btn
                        :text="t('COMMON.EDIT')"
                        color="primary"
                        variant="tonal"
                        :disabled="entry.edit"
                        :prepend-icon="mdiPencil"
                        @click.prevent="entry.edit=true"
                    ></v-btn>

                    <v-btn
                        :text="t('COMMON.DELETE')"
                        color="error"
                        variant="tonal"
                        :prepend-icon="mdiDelete"
                        @click.prevent="handleConfirmDelete(entry)"
                    ></v-btn>
                </div>
            </v-card-actions>
        </template>
    </v-data-table-server>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, onMounted, ref, watch} from 'vue';
    import {useDisplay} from 'vuetify';
    import VacancyInfo from '../../../../model/vacancy/VacancyInfo';
    import VacancyNote from '../../../../model/vacancy/VacancyNote';
    import ErrorResponse from '../../../../model/transport-response/ErrorResponse';
    import ErrorValidation from '../../../../model/transport-response/ErrorValidation';
    import handleApiResponse, {clearFormErrors, processApiResponse} from '../../../../module/HandleApiResponse';
    import {useVacancyPageStore} from '../../store';
    import {useFlashStore} from '../../../../component/general/app-flash/store';
    import {formatDateTime} from '../../../../utils/DateUtils';
    import _cloneDeep from 'lodash/cloneDeep';
    import Paginator from '../../../../model/transport-response/Paginator';
    import _debounce from 'lodash/debounce';
    import {itemsPerPageOptions} from '../../../../utils/itemsPerPageOptions';
    import {mdiDelete, mdiPencil} from '@mdi/js';
    import BaseCollectionTableOptions, {SortByInterface} from '../../../../types/BaseCollectionTableOptions';
    import {scrollToDialogText} from '../../../../utils/ScrollUtils';
    import NoteInfoFilters from '../../../../model/note/NoteInfoFilters';
    import NoteInfo from '../../../../model/note/NoteInfo';
    import NoteInfoCollectionFactory from '../../../../model-factory/note/NoteInfoCollectionFactory';
    import NoteInfoCollection from '../../../../model/note/NoteInfoCollection';
    import {useNotePageStore} from '../../../note-page/store';
    import AppHtml from '../../../../component/general/AppHtml.vue';

    const {t} = useI18n();
    const props = defineProps({
        item: {
            type: VacancyInfo,
            required: true,
        },
    });

    const notePageStore = useNotePageStore();
    const vacancyPageStore = useVacancyPageStore(); // todo: remove vacancyPageStore; use notePageStore instead it
    const flashStore = useFlashStore();
    const emit = defineEmits(['deleted']);

    const loading = computed(() => notePageStore.loading);
    // a note in the table, with the flag of its inline editor
    type EditableNoteInfo = NoteInfo & {edit: boolean};
    const items = ref<EditableNoteInfo[]>([]);
    // made a copy, items could be changed separated from original version
    const itemsLoaded = ref([] as NoteInfo[]); // original loaded items
    const cloneItems = () => _cloneDeep(itemsLoaded.value).map(item => ({...item, edit: false}));

    const filters = ref<NoteInfoFilters>(new NoteInfoFilters(1, 5));
    filters.value.reset();
    filters.value.sort = 'noted_at ASC';
    filters.value.vacancy = props.item?.id;

    const errors = ref<ErrorValidation>(new ErrorValidation());
    const paginator = ref<Paginator>(new Paginator());
    const availableSortBy = ref<string[]>([] as string[]);
    const availableFilters = ref({} as object | null);

    const loadNoteCollection = _debounce(async () => {
        clearFormErrors(errors.value);
        await processApiResponse(notePageStore.loadCollection(filters.value as NoteInfoFilters), errors.value, new NoteInfoCollectionFactory())
            .then((data: NoteInfoCollection) => {
                // update the originally loaded items
                itemsLoaded.value = data.items;
                paginator.value = data.paginator;
                availableSortBy.value = data.filters?.availableSortBy || [];
                availableFilters.value = {...notePageStore.availableFilters, ...data.filters?.availableFilters ?? {}};
            }, (response: ErrorResponse) => {
                flashStore.addError({text: response.message});
            });
    }, 300);

    watch(
        () => itemsLoaded.value,
        () => items.value = cloneItems(),
        {deep: true},
    );

    onMounted(async () => {
        await loadNoteCollection();
    });

    const tableSortBy = ref(filters.value.sortBy as SortByInterface[]);
    const onTableOptionsUpdated = async (options: BaseCollectionTableOptions) => {
        const [sort] = options.sortBy || [] as SortByInterface[];
        filters.value.sort = sort?.key && sort?.order ? `${sort.key} ${sort.order}` : null;
        await loadNoteCollection();
        scrollToDialogText();
    };

    // three columns do not fit a phone: every note is shown as a stacked block there
    const {xs} = useDisplay();
    const cellProps = ({column}: { column: { key: string | null } }) => ({class: `note-cell-${column.key}`});

    const headers = computed(() => [
        {title: t('COMMON.NOTED_AT'), key: 'notedAt', sortable: true, width: '150px'},
        {title: t('COMMON.NOTE'), key: 'description', sortable: false},

        {title: t('COMMON.ACTIONS'), key: 'actions', sortable: false, width: '150px'},
    ]);

    const handleConfirmDelete = async (item: VacancyNote) => {
        if (window.confirm(t('NOTE.DELETE_CONFIRM'))) {
            clearFormErrors(errors.value);
            const result = await handleApiResponse(vacancyPageStore.deleteNote(props.item?.id as string, item.id), errors.value);

            if (!result || errors.value.message) {
                flashStore.addError({text: errors.value.message ?? t('VACANCY_NOTE.DELETE_FAILED')});
                return;
            }

            flashStore.addSuccess({text: t('VACANCY_NOTE.DELETED')});
            await loadNoteCollection();
            emit('deleted');
        }
    };

    const onClickSaveNote = async (item, description: string | null) => {
        clearFormErrors(errors.value);
        const data = {properties: ['description'], description: description};
        const result = await handleApiResponse(vacancyPageStore.patchNote(props.item?.id as string, item.id as string, data), errors.value);

        if (!result || errors.value.message) {
            flashStore.addError({text: errors.value.message ?? t('VACANCY_NOTE.UPDATE_FAILED')});
            return;
        }

        flashStore.addSuccess({text: t('VACANCY_NOTE.UPDATED')});
        item.edit = false;
        await loadNoteCollection();
    };
</script>

<style lang="scss">
    .v-table.hide-items-per-page-options .v-data-table-footer__items-per-page {
        display: none !important;
    }

    // stacked layout: the text and the buttons take the whole width under their label
    .notes-table .v-data-table__tr--mobile {
        > .note-cell-description,
        > .note-cell-actions {
            grid-template-columns: minmax(0, 1fr);

            .v-data-table__td-value {
                justify-self: stretch;
                text-align: start;
                min-width: 0;
            }
        }
    }
</style>
