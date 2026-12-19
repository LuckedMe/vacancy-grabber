<template>
    <div id="chart-dashboard-vacancy-status">
        <vue-apex-charts
            type="bar"
            :height="height"
            :options="chartOptions"
            :series="series"
        ></vue-apex-charts>
    </div>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import VueApexCharts from 'vue3-apexcharts';
    import type {ApexOptions} from 'apexcharts';
    import {computed, PropType} from 'vue';
    import VacancyStatusDashboard from '../../../../model/dashboard/VacancyStatusDashboard';

    const {t} = useI18n();
    const props = defineProps({
        height: {type: [Number], default: 350},
        vacancyStatusDashboard: {
            type: Object as PropType<VacancyStatusDashboard>,
            required: true,
        },
    });

    const counts = computed((): number[] => [
        props.vacancyStatusDashboard?.totalPending ?? 0,
        props.vacancyStatusDashboard?.totalInProgress ?? 0,
    ]);

    const chartOptions = computed((): ApexOptions => {
        return {

            chart: {
                type: 'bar',
                height: props.height,
            },
            plotOptions: {
                bar: {
                    distributed: true, // dependent color for each column
                    // columnWidth: '45%',
                    borderRadius: 4,
                    borderRadiusApplication: 'end',
                    horizontal: false,
                },
            },
            colors: ['#2196F3', '#00BFA5'],
            dataLabels: {
                enabled: false,
            },
            // title: {align: 'left', text: 'title' },
            xaxis: {
                // The count is part of the category text, not added by a labels.formatter:
                // vue3-apexcharts copies the options with JSON.parse(JSON.stringify()) on every
                // update, which drops functions, so a formatter never sees the reloaded data.
                categories: [
                    `${t('DASHBOARD.PENDING')}: ${counts.value[0]}`,
                    `${t('DASHBOARD.IN_PROGRESS')}: ${counts.value[1]}`,
                ],
            },
        };
    });

    const series = computed(() => [
        {
            name: t('DASHBOARD.VACANCIES'),
            data: counts.value,
        },
    ]);

</script>

<style>
    #chart-dashboard-vacancy-status {
        padding: 0;
        max-width: 100%;
        margin: 0 auto;
    }
</style>
