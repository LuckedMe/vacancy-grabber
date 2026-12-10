<template>
    <v-row justify="center">
        <v-col cols="12" md="12">
            <v-card variant="outlined" class="mx-auto" min-height="200px">
                <v-card-title>Vacancy Status</v-card-title>
                <v-card-item>
                    <dashboard-vacancy-status height="200" :vacancy-status-dashboard="vacancyStatusDashboard"></dashboard-vacancy-status>
                </v-card-item>
            </v-card>
        </v-col>
    </v-row>

    <v-row justify="center">
        <v-col cols="12" md="12">
            <v-card variant="outlined" class="mx-auto" min-height="200px">
                <v-card-title>Monthly Resume Sent</v-card-title>
                <v-card-item>
                    <dashboard-resume-sent-monthly height="200" :items="monthlyItems"></dashboard-resume-sent-monthly>
                </v-card-item>
            </v-card>
        </v-col>
    </v-row>

    <v-row justify="center">
        <v-col cols="12" md="12">
            <v-card variant="outlined" class="mx-auto" min-height="200px">
                <v-card-title>Daily Resume Sent</v-card-title>
                <v-card-item>
                    <dashboard-resume-sent-daily height="200" :items="monthlyItems"></dashboard-resume-sent-daily>
                </v-card-item>
            </v-card>
        </v-col>
    </v-row>

    <v-row justify="center">
        <v-col cols="12" md="12">
            <v-card variant="outlined" class="mx-auto" min-height="200px">
                <v-card-title>Vacancy Status</v-card-title>
                <v-card-item>
                    <dashboard-vacancy-status height="200" :vacancy-status-dashboard="vacancyStatusDashboard"></dashboard-vacancy-status>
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
    import DashboardVacancyStatus from './dashboard/DashboardVacancyStatus.vue';
    import {onMounted, ref} from 'vue';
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

    const dashboardPageStore = useDashboardPageStore();
    const errors = ref<ErrorValidation>(new ErrorValidation());

    const vacancyStatusDashboard = ref<VacancyStatusDashboard>({
        totalPending: 0,
        totalInProgress: 0,
        totalDone: 0,
    } as VacancyStatusDashboard);

    const monthlyItems = ref<ResumeSentDashboardInfo[]>([] as ResumeSentDashboardInfo[]);

    onMounted(async () => {
        // loadDashboardVacancyStatus
        await processApiResponse(dashboardPageStore.loadDashboardVacancyStatus(), errors.value, new VacancyStatusDashboardFactory())
            .then((data: VacancyStatusDashboard) => {
                vacancyStatusDashboard.value.totalPending = data.totalPending;
                vacancyStatusDashboard.value.totalInProgress = data.totalInProgress;
                vacancyStatusDashboard.value.totalDone = data.totalDone;
            });

        // loadDashboardResumeSentCollection
        await processApiResponse(dashboardPageStore.loadDashboardResumeSentCollection(), errors.value, new ResumeSentDashboardInfoCollectionFactory())
            .then((data: ResumeSentDashboardInfoCollection) => {
                monthlyItems.value = data.items;
            });


        console.log('222222222222222222222');
    });



</script>
