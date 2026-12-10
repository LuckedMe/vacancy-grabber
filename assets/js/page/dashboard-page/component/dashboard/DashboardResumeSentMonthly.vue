<template>
    <div id="chart-dashboard-resume-sent-monthly">
        <vue-apex-charts
            type="area"
            :height="height"
            :options="chartOptions"
            :series="series"
        ></vue-apex-charts>
    </div>
</template>

<script setup lang="ts">
    import VueApexCharts from 'vue3-apexcharts';
    import {computed, PropType} from 'vue';
    import ResumeSentDashboardInfo from '../../../../model/dashboard/ResumeSentDashboardInfo';
    import _forEach from 'lodash/forEach';
    import _groupBy from 'lodash/groupBy';
    import _sumBy from 'lodash/sumBy';
    import dayjs from 'dayjs';
    import {formatDate} from '../../../../utils/DateUtils';

    const props = defineProps({
        height: {type: [Number], default: 350},
        items: {
            type: Array as PropType<ResumeSentDashboardInfo[]>,
            required: true,
        },
    });

    const chartOptions = computed(() => {
        return {
            chart: {
                type: 'area',
                stacked: false,
                height: props.height,
                zoom: {
                    type: 'x',
                    enabled: false,
                    autoScaleYaxis: true,
                },
                toolbar: {
                    autoSelected: 'zoom',
                },
            },
            dataLabels: {
                enabled: false,
            },
            markers: {
                size: 4,
            },
            title: {
                text: 'Resume Sent by Month',
                align: 'left',
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    inverseColors: false,
                    opacityFrom: 0.5,
                    opacityTo: 0,
                    stops: [0, 90, 100],
                },
            },
            yaxis: {
                // labels: {
                //     formatter: function (val) {
                //         console.log('formatter:0:  ', val);
                //         return val;
                //         ///return '$' + (val / 1000000).toFixed(0)
                //     },
                // },
                // title: {text: 'Count Sent Resume'},
            },
            xaxis: {
                type: 'datetime',
                labels: {
                    formatter: (val) => {
                        return formatDate(dayjs(val), 'YYYY MMM');
                    },
                },
            },
            tooltip: {
                shared: false,
                // y: {
                //     formatter: function (val) {
                //         console.log('formatter:2:  ', val);
                //         return val;
                //         //return '$' + (val / 1000000).toFixed(0)
                //     },
                // },
            },
        };
    });

    const series = computed(() => {

        const vacancies = {
            name: 'Vacancies Created',
            data: [],
        };

        const resumeSent = {
            name: 'Resume Sent',
            data: [],
        };

        const deadLine = {
            name: 'Dead Line',
            data: [],
        };

        const months = _groupBy(props.items, (item: ResumeSentDashboardInfo) => item.date.startOf('month').valueOf());

        _forEach(months, (items: ResumeSentDashboardInfo[], key: string) => {
            const month = Number(key);

            vacancies.data.push([month, _sumBy(items, 'vacancies')]);
            resumeSent.data.push([month, _sumBy(items, 'resumeSent')]);
            deadLine.data.push([month, _sumBy(items, 'deadLine')]);
        });

        return [
            //vacancies,
            resumeSent,
            //deadLine,
        ];
    });
</script>

<style>
    #chart-dashboard-resume-sent-monthly {
        max-width: 100%;
        margin: 35px auto;
    }
</style>
