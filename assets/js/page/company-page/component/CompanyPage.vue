<template>
    <company-page-filters
        @filters:reset="onFiltersReset"
        @filters:update="onFiltersUpdate"
        @filters:submit="onFiltersSubmit"
    ></company-page-filters>

    <v-divider class="mt-5"></v-divider>

    <v-data-table-server
        v-model:page="companyPageStore.filters.page as number"
        v-model:items-per-page="companyPageStore.filters.perPage as number"
        v-model:items-length="companyPageStore.paginator.total as number"
        v-model:sort-by="tableSortBy"
        v-model:expanded="expanded"
        :cell-props="cellProps"
        :mobile="stacked"
        class="company-table"
        :loading="loading"
        :must-sort="true"
        :multi-sort="false"
        :headers="headers"
        :items="items"
        :items-per-page-options="itemsPerPageOptions"
        item-value="id"
        @update:options="onTableOptionsUpdated"
    >
        <template #item.name="{ item: entry }">
            <div>
                <span>
                    <strong><a :href="entry.url ?? undefined" target="_blank">{{ entry.name }}</a></strong>
                </span>
            </div>

            <v-card-actions class="mb-5 flex-wrap" style="position: relative; left: -10px;">
                <v-btn
                    :text="t('NOTE.VACANCIES')"
                    :prepend-icon="mdiBriefcase"
                    color="primary"
                    variant="tonal"
                    :href="RouteGenerator.generate('web.vacancy', filterUrlParams({company: entry.id}))"
                ></v-btn>

                <v-btn
                    :text="t('COMPANY.ALL_NOTES')"
                    :prepend-icon="mdiNoteMultiple"
                    color="primary"
                    variant="tonal"
                    :href="RouteGenerator.generate('web.note', filterUrlParams({company: entry.id}))"
                ></v-btn>

                <v-btn
                    :text="t('VACANCY.ADD_COMPANY_NOTE')"
                    :prepend-icon="mdiNotePlus"
                    color="primary"
                    variant="tonal"
                    @click.prevent="handleDialogActivator('noteCreate', entry)"
                ></v-btn>

                <v-btn
                    :text="t('VACANCY.LATEST_NOTES', {count: entry.notesCount})"
                    :disabled="entry.notesCount === 0"
                    :prepend-icon="isExpanded(entry) ? mdiChevronUp : mdiChevronDown"
                    color="primary"
                    variant="tonal"
                    @click.prevent="toggleExpanded(entry)"
                ></v-btn>

                <v-btn
                    :text="t('VACANCY.NOTES', {count: entry.notesCount})"
                    :disabled="entry.notesCount === 0"
                    :prepend-icon="mdiViewList"
                    color="primary"
                    variant="tonal"
                    @click.prevent="handleDialogActivator('noteList', entry)"
                ></v-btn>
            </v-card-actions>
        </template>

        <template #item.created_at="{ item: entry }">
            {{ formatDateTime(entry.createdAt) }}
        </template>

        <template #expanded-row="{ columns, item: entry }">
            <tr v-if="entry.notesCount > 0">
                <td :colspan="columns.length" class="py-3">
                    <h3 class="mb-2">
                        {{ t('VACANCY.COMPANY_NOTES_COUNT', {count: entry.notesCount}) }}
                    </h3>
                    <company-notes-list
                        :key="entry.notesCount"
                        :company-id="entry.id"
                        @deleted="loadCollection"
                    ></company-notes-list>
                </td>
            </tr>
        </template>
    </v-data-table-server>

    <company-note-create-dialog
        v-if="dialogs.noteCreate.model"
        v-model:dialog="dialogs.noteCreate.model"
        :company-id="item?.id as string"
        @confirmed="handleDialogDeActivator('noteCreate', true)"
        @canceled="handleDialogDeActivator('noteCreate', false)"
    ></company-note-create-dialog>

    <company-notes-dialog
        v-if="dialogs.noteList.model"
        v-model:dialog="dialogs.noteList.model"
        :item="item as CompanyInfo"
        @deleted="loadCollection"
        @canceled="handleDialogDeActivator('noteList', false)"
    ></company-notes-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, ref, watch} from 'vue';
    import {useDisplay} from 'vuetify';
    import {useCompanyPageStore} from '../store';
    import {itemsPerPageOptions} from '../../../utils/itemsPerPageOptions';
    import CompanyPageFilters from './CompanyPageFilters.vue';
    import _cloneDeep from 'lodash/cloneDeep';
    import _debounce from 'lodash/debounce';
    import BaseCollectionTableOptions, {SortByInterface} from '../../../types/BaseCollectionTableOptions';
    import {useFlashStore} from '../../../component/general/app-flash/store';
    import {clearFormErrors, processApiResponse} from '../../../module/HandleApiResponse';
    import ErrorResponse from '../../../model/transport-response/ErrorResponse';
    import {formatDateTime} from '../../../utils/DateUtils';
    import CompanyInfo from '../../../model/company/CompanyInfo';
    import CompanyInfoCollectionFactory from '../../../model-factory/company/CompanyInfoCollectionFactory';
    import CompanyInfoCollection from '../../../model/company/CompanyInfoCollection';
    import RouteGenerator from '../../../module/RouteGenerator';
    import {filterUrlParams} from '../../../utils/UrlUtils';
    import {scrollToDataTable} from '../../../utils/ScrollUtils';
    import CompanyNotesList from '../../../component/general/company-notes/CompanyNotesList.vue';
    import CompanyNoteCreateDialog from '../../../component/general/company-notes/CompanyNoteCreateDialog.vue';
    import CompanyNotesDialog from './dialog/CompanyNotesDialog.vue';
    import {mdiBriefcase, mdiChevronDown, mdiChevronUp, mdiNoteMultiple, mdiNotePlus, mdiViewList} from '@mdi/js';

    const {t} = useI18n();
    const companyPageStore = useCompanyPageStore();
    const loading = computed(() => companyPageStore.loading);
    const flashStore = useFlashStore();

    // as on the vacancies page: below 850px every company is shown as a stacked block
    const {width} = useDisplay();
    const stacked = computed(() => width.value < 850);
    const cellProps = ({column}: { column: { key: string | null } }) => ({class: `company-cell-${column.key}`});

    const headers = computed(() => [
        {title: t('COMPANY.COLUMN_DESCRIPTION'), key: 'name', sortable: companyPageStore.hasSortBy('name')},
        {title: t('COMMON.CREATED_AT'), key: 'created_at', sortable: companyPageStore.hasSortBy('created_at'), width: '150px'},
    ]);

    const item = ref(null as CompanyInfo | null);
    const items = ref([] as CompanyInfo[]);
    const expanded = ref([] as string[]);
    const isExpanded = (row: CompanyInfo): boolean => expanded.value.includes(row.id);
    const toggleExpanded = (row: CompanyInfo): void => {
        expanded.value = isExpanded(row)
            ? expanded.value.filter(id => id !== row.id)
            : [...expanded.value, row.id];
    };

    // made a copy, items could be changed separated from original version
    const cloneItems = () => _cloneDeep(companyPageStore.items).map(item => ({...item, edit: false}));
    const loadCollection = _debounce(async () => {
        clearFormErrors(companyPageStore.errors);
        await processApiResponse(companyPageStore.loadCollection(), companyPageStore.errors, new CompanyInfoCollectionFactory())
            .then((data: CompanyInfoCollection) => {
                // update the originally loaded items
                companyPageStore.items = data.items;
                companyPageStore.paginator = data.paginator;
                companyPageStore.availableSortBy = data.filters?.availableSortBy || [];
                companyPageStore.availableFilters = {...companyPageStore.availableFilters, ...data.filters?.availableFilters ?? {}};
                // update sort
                // companyPageStore.filters.sort = data.filters?.sort ?? null;
                // tableSortBy.value = companyPageStore.filters.sortBy;
            }, (response: ErrorResponse) => {
                flashStore.addError({text: response.message});
            });
    }, 300);

    watch(
        () => companyPageStore.items,
        () => {
            items.value = cloneItems();

            // a row whose last note was deleted has nothing to show: it is collapsed
            expanded.value = expanded.value.filter(id => !items.value.some(row => row.id === id && row.notesCount === 0));

            // the notes dialog shows the count of its company: give it the reloaded one
            if (dialogs.value.noteList.model) {
                item.value = items.value.find(row => row.id === item.value?.id) ?? item.value;
            }
        },
        {deep: true},
    );

    const onFiltersReset = (): void => {
        onFiltersSubmit();
    };

    const onFiltersUpdate = (): void => {
        companyPageStore.filters.pushUrlParams();
        loadCollection();
    };

    const onFiltersSubmit = (): void => {
        companyPageStore.filters.page = 1;
        companyPageStore.filters.pushUrlParams();
        loadCollection();
    };

    const tableSortBy = ref(companyPageStore.filters.sortBy as SortByInterface[]);
    const onTableOptionsUpdated = (options: BaseCollectionTableOptions) => {
        const [sort] = options.sortBy || [] as SortByInterface[];
        companyPageStore.filters.sort = sort?.key && sort?.order ? `${sort.key} ${sort.order}` : null;
        companyPageStore.filters.pushUrlParams();
        loadCollection();
        scrollToDataTable();
    };

    // dialogs
    const dialogs = ref({
        noteCreate: {model: false},
        noteList: {model: false},
    });

    const handleDialogActivator = (action: 'noteCreate' | 'noteList', activatorItem: CompanyInfo): void => {
        item.value = activatorItem;
        dialogs.value[action].model = true;
    };

    const handleDialogDeActivator = (action: 'noteCreate' | 'noteList', confirmed: boolean): void => {
        dialogs.value[action].model = false;
        item.value = null;
        confirmed && loadCollection();
    };
</script>

<style lang="scss">
    .company-table .v-data-table__tbody td {
        padding-top: 20px;
        vertical-align: top;
    }

    // stacked layout: the name and the buttons take the whole width under their label
    .company-table .v-data-table__tr--mobile {
        > .company-cell-name {
            grid-template-columns: minmax(0, 1fr);

            .v-data-table__td-value {
                justify-self: start;
                text-align: start;
                min-width: 0;
            }
        }
    }
</style>
