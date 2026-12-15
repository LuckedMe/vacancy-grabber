<template>
    <v-row justify="center">
        <v-col cols="12" md="12">
            <v-card variant="outlined" class="mx-auto" min-height="200px">
                <v-card-title>{{ t('DASHBOARD.VACANCY_STATUS') }}</v-card-title>
                <v-card-item>
                    <dashboard-vacancy-status :height="200" :vacancy-status-dashboard="vacancyStatusDashboard"></dashboard-vacancy-status>
                </v-card-item>
            </v-card>
        </v-col>
    </v-row>

    <v-row justify="center">
        <v-col cols="12" md="12">
            <v-card variant="outlined" class="mx-auto" min-height="200px">
                <v-card-title>{{ t('DASHBOARD.LAST_30_DAYS') }}</v-card-title>
                <v-card-item>
                    <p v-if="nothingSentRecently" class="py-4">
                        {{ t('DASHBOARD.NOTHING_LAST_30_DAYS') }}
                    </p>
                    <dashboard-resume-sent-daily v-else :title="t('DASHBOARD.CHART_LAST_30_DAYS')" :days="30" :height="200" :items="monthlyItems"></dashboard-resume-sent-daily>
                </v-card-item>
            </v-card>
        </v-col>
    </v-row>

    <v-row justify="center">
        <v-col cols="12" md="12">
            <v-card variant="outlined" class="mx-auto" min-height="200px">
                <v-card-title>{{ t('DASHBOARD.MONTHLY') }}</v-card-title>
                <v-card-item>
                    <p v-if="nothingSent" class="py-4">
                        {{ t('DASHBOARD.NOTHING_SENT') }}
                    </p>
                    <dashboard-resume-sent-monthly v-else :height="200" :items="monthlyItems"></dashboard-resume-sent-monthly>
                </v-card-item>
            </v-card>
        </v-col>
    </v-row>

    <v-row justify="center">
        <v-col cols="12" md="12">
            <v-card variant="outlined" class="mx-auto" min-height="200px">
                <v-card-title>{{ t('DASHBOARD.ALL_TIME_DAILY') }}</v-card-title>
                <v-card-item>
                    <p v-if="nothingSent" class="py-4">
                        {{ t('DASHBOARD.NOTHING_SENT') }}
                    </p>
                    <dashboard-resume-sent-daily v-else :title="t('DASHBOARD.CHART_ALL_TIME')" :height="200" :items="monthlyItems"></dashboard-resume-sent-daily>
                </v-card-item>
            </v-card>
        </v-col>
    </v-row>

<!--    <v-row justify="center">-->
<!--        <v-col cols="12" md="6">-->
<!--            <v-card variant="outlined" class="mx-auto" min-height="550px">-->
<!--                <v-card-title>Dead Line</v-card-title>-->
<!--                <v-card-item>-->
<!--                    <dashboard-dead-line-zoomable></dashboard-dead-line-zoomable>-->
<!--                </v-card-item>-->
<!--            </v-card>-->
<!--        </v-col>-->
<!--    </v-row>-->
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import DashboardVacancyStatus from './dashboard/DashboardVacancyStatus.vue';
    import {computed, onMounted, ref} from 'vue';
    import {processApiResponse} from '../../../module/HandleApiResponse';
    import ResumeSentDashboardInfoCollectionFactory
        from '../../../model-factory/dashboard/ResumeSentDashboardInfoCollectionFactory';
    import ResumeSentDashboardInfoCollection
        from '../../../model/dashboard/ResumeSentDashboardInfoCollection';
    import {useDashboardPageStore} from '../store';
    import ErrorValidation from '../../../model/transport-response/ErrorValidation';
    import VacancyStatusDashboard from '../../../model/dashboard/VacancyStatusDashboard';
    import VacancyStatusDashboardFactory from '../../../model-factory/dashboard/VacancyStatusDashboardFactory';
    import ResumeSentDashboardInfo from '../../../model/dashboard/ResumeSentDashboardInfo';
    import DashboardResumeSentMonthly from './dashboard/DashboardResumeSentMonthly.vue';
    import DashboardResumeSentDaily from './dashboard/DashboardResumeSentDaily.vue';

    const {t} = useI18n();
    const dashboardPageStore = useDashboardPageStore();
    const errors = ref<ErrorValidation>(new ErrorValidation());

    const vacancyStatusDashboard = ref<VacancyStatusDashboard>(new VacancyStatusDashboard(0, 0, 0));

    const monthlyItems = ref<ResumeSentDashboardInfo[]>([] as ResumeSentDashboardInfo[]);
    // an empty grid says nothing: once the data is here and holds no sent resume, a text is shown instead
    const isResumeSentLoaded = ref(false);
    const hasSent = (items: ResumeSentDashboardInfo[]): boolean => items.some(item => (item.resumeSent ?? 0) > 0);
    const nothingSent = computed(() => isResumeSentLoaded.value && !hasSent(monthlyItems.value));
    // the entries are days, up to today
    const nothingSentRecently = computed(() => isResumeSentLoaded.value && !hasSent(monthlyItems.value.slice(-30)));

    onMounted(async () => {
        // loadDashboardVacancyStatus
        await processApiResponse(dashboardPageStore.loadDashboardVacancyStatus(), errors.value, new VacancyStatusDashboardFactory())
            .then((data: VacancyStatusDashboard) => {
                vacancyStatusDashboard.value = data;
            });

        // loadDashboardResumeSentCollection
        await processApiResponse(dashboardPageStore.loadDashboardResumeSentCollection(), errors.value, new ResumeSentDashboardInfoCollectionFactory())
            .then((data: ResumeSentDashboardInfoCollection) => {
                monthlyItems.value = data.items;
                isResumeSentLoaded.value = true;
            });
    });
</script>
