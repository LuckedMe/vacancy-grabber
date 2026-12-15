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
                categories: [
                    t('DASHBOARD.PENDING'),
                    t('DASHBOARD.IN_PROGRESS'),
                ],
                labels: {
                    formatter: (label: string, param, opts?: { i?: number, w?: object }) => {

                        const index = opts?.i;
                        const w = opts?.w as { config?: { series?: { data?: [], name?: string, group?: string }[] } }; // ApexCharts

                        if (index !== undefined && index >= 0
                            // a count of 0 is shown too
                            && (w?.config?.series?.[0]?.data?.[index] ?? null) !== null
                        ) {
                            const total = w?.config?.series?.[0]?.data?.[index] ?? 0;

                            return `${label}: ${total}`;
                        }

                        return label;
                    },
                },
            },
        };
    });

    const series = computed(() => [
        {
            name: t('DASHBOARD.VACANCIES'),
            data: [
                props.vacancyStatusDashboard?.totalPending,
                props.vacancyStatusDashboard?.totalInProgress,
            ],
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
