<template>
    <note-page-filters
        @filters:reset="onFiltersReset"
        @filters:update="onFiltersUpdate"
        @filters:submit="onFiltersSubmit"
    ></note-page-filters>

    <v-divider class="mt-5"></v-divider>

    <v-data-table-server
        v-model:page="notePageStore.filters.page as number"
        v-model:items-per-page="notePageStore.filters.perPage as number"
        v-model:items-length="notePageStore.paginator.total as number"
        v-model:sort-by="tableSortBy"
        :cell-props="cellProps"
        :mobile="stacked"
        class="note-table"
        :loading="loading"
        :must-sort="true"
        :multi-sort="false"
        :headers="headers"
        :items="items"
        :items-per-page-options="itemsPerPageOptions"
        item-value="id"
        @update:options="onTableOptionsUpdated"
    >
        <template #item.description="{ item: entry }">
            <div class="note-content">
                <div v-if="entry.companyName">
                    <strong>
                        <a v-if="entry.companyUrl" :href="entry.companyUrl" target="_blank">{{ entry.companyName }}</a>
                        <template v-else>{{ entry.companyName }}</template>
                    </strong>
                </div>

                <app-html :html="entry.description" max-width="800px"></app-html>
            </div>

            <v-card-actions v-if="entry.companyId" class="mb-5 flex-wrap" style="position: relative; left: -10px;">
                <v-btn
                    :text="t('NOTE.VACANCIES')"
                    :prepend-icon="mdiBriefcase"
                    color="primary"
                    variant="tonal"
                    :href="RouteGenerator.generate('web.vacancy', filterUrlParams({company: entry.companyId}))"
                ></v-btn>

                <v-btn
                    :text="t('NOTE.COMPANY_NOTES')"
                    :prepend-icon="mdiNoteMultiple"
                    color="primary"
                    variant="tonal"
                    :href="RouteGenerator.generate('web.note', filterUrlParams({company: entry.companyId}))"
                ></v-btn>
            </v-card-actions>
        </template>

        <template #item.noted_at="{ item: entry }">
            {{ formatDateTime(entry.notedAt) }}
        </template>

        <template #item.created_at="{ item: entry }">
            {{ formatDateTime(entry.createdAt) }}
        </template>
    </v-data-table-server>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, ref, watch} from 'vue';
    import {useDisplay} from 'vuetify';
    import {useNotePageStore} from '../store';
    import {itemsPerPageOptions} from '../../../utils/itemsPerPageOptions';
    import NotePageFilters from './NotePageFilters.vue';
    import _cloneDeep from 'lodash/cloneDeep';
    import _debounce from 'lodash/debounce';
    import BaseCollectionTableOptions, {SortByInterface} from '../../../types/BaseCollectionTableOptions';
    import {useFlashStore} from '../../../component/general/app-flash/store';
    import {clearFormErrors, processApiResponse} from '../../../module/HandleApiResponse';
    import ErrorResponse from '../../../model/transport-response/ErrorResponse';
    import {formatDateTime} from '../../../utils/DateUtils';
    import NoteInfo from '../../../model/note/NoteInfo';
    import NoteInfoCollectionFactory from '../../../model-factory/note/NoteInfoCollectionFactory';
    import NoteInfoCollection from '../../../model/note/NoteInfoCollection';
    import RouteGenerator from '../../../module/RouteGenerator';
    import {filterUrlParams} from '../../../utils/UrlUtils';
    import {scrollToDataTable} from '../../../utils/ScrollUtils';
    import AppHtml from '../../../component/general/AppHtml.vue';
    import {mdiBriefcase, mdiNoteMultiple} from '@mdi/js';

    const {t} = useI18n();
    const notePageStore = useNotePageStore();
    const loading = computed(() => notePageStore.loading);
    const flashStore = useFlashStore();

    // as on the companies page: below 850px every note is shown as a stacked block
    const {width} = useDisplay();
    const stacked = computed(() => width.value < 850);
    const cellProps = ({column}: { column: { key: string | null } }) => ({class: `note-cell-${column.key}`});

    const headers = computed(() => [
        {title: t('NOTE.COLUMN_DESCRIPTION'), key: 'description', sortable: false},
        {title: t('COMMON.NOTED_AT'), key: 'noted_at', sortable: notePageStore.hasSortBy('noted_at'), width: '150px'},
        {title: t('COMMON.CREATED_AT'), key: 'created_at', sortable: notePageStore.hasSortBy('created_at'), width: '150px'},
    ]);

    const items = ref([] as NoteInfo[]);
    // made a copy, items could be changed separated from original version
    const cloneItems = () => _cloneDeep(notePageStore.items).map(item => ({...item, edit: false}));
    const loadCollection = _debounce(async () => {
        clearFormErrors(notePageStore.errors);
        await processApiResponse(notePageStore.loadCollection(), notePageStore.errors, new NoteInfoCollectionFactory())
            .then((data: NoteInfoCollection) => {
                // update the originally loaded items
                notePageStore.items = data.items;
                notePageStore.paginator = data.paginator;
                notePageStore.availableSortBy = data.filters?.availableSortBy || [];
                notePageStore.availableFilters = {...notePageStore.availableFilters, ...data.filters?.availableFilters ?? {}};
                // update sort
                // notePageStore.filters.sort = data.filters?.sort ?? null;
                // tableSortBy.value = notePageStore.filters.sortBy;
            }, (response: ErrorResponse) => {
                flashStore.addError({text: response.message});
            });
    }, 300);

    watch(
        () => notePageStore.items,
        () => items.value = cloneItems(),
        {deep: true},
    );

    const onFiltersReset = (): void => {
        onFiltersSubmit();
    };

    const onFiltersUpdate = (): void => {
        notePageStore.filters.pushUrlParams();
        loadCollection();
    };

    const onFiltersSubmit = (): void => {
        notePageStore.filters.page = 1;
        notePageStore.filters.pushUrlParams();
        loadCollection();
    };

    const tableSortBy = ref(notePageStore.filters.sortBy as SortByInterface[]);
    const onTableOptionsUpdated = (options: BaseCollectionTableOptions) => {
        const [sort] = options.sortBy || [] as SortByInterface[];
        notePageStore.filters.sort = sort?.key && sort?.order ? `${sort.key} ${sort.order}` : null;
        notePageStore.filters.pushUrlParams();
        loadCollection();
        scrollToDataTable();
    };

</script>

<style lang="scss">
    .note-table .v-data-table__tbody td {
        padding-top: 20px;
        vertical-align: top;
    }

    // a long word or URL breaks anywhere instead of widening the table;
    // the note text sets its own wrapping inline, hence !important
    .note-table .note-content {
        min-width: 0;
        overflow-wrap: anywhere;

        > div {
            overflow-wrap: anywhere !important;
        }
    }

    // stacked layout: the note and the buttons take the whole width under their label
    .note-table .v-data-table__tr--mobile {
        > .note-cell-description {
            grid-template-columns: minmax(0, 1fr);

            .v-data-table__td-value {
                justify-self: start;
                text-align: start;
                min-width: 0;
            }
        }
    }
</style>
