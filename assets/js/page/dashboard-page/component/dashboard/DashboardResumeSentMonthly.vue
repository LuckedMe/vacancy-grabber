<template>
    <div
        id="chart-dashboard-resume-sent-monthly"
        @wheel.capture="zoomOnlyWithCtrl"
        @mousedown.capture="zoomOnlyWithCtrl"
    >
        <vue-apex-charts
            type="area"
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
    import ResumeSentDashboardInfo from '../../../../model/dashboard/ResumeSentDashboardInfo';
    import _forEach from 'lodash/forEach';
    import _groupBy from 'lodash/groupBy';
    import _sumBy from 'lodash/sumBy';
    import {formatDate} from '../../../../utils/DateUtils';

    const {t} = useI18n();
    const props = defineProps({
        height: {type: [Number], default: 350},
        items: {
            type: Array as PropType<ResumeSentDashboardInfo[]>,
            required: true,
        },
    });

    // Without Ctrl (Cmd on macOS) the event never reaches the chart, so the page scrolls as usual.
    const zoomOnlyWithCtrl = (event: MouseEvent) => {
        if (!event.ctrlKey && !event.metaKey) {
            event.stopPropagation();
        }
    };

    // with a few sent resumes one tick each, otherwise the chart picks round numbers itself
    const smallMaximum = computed((): number | undefined => {
        const max = Math.max(...series.value[0].data.map(point => point.y), 1);

        return max <= 5 ? max : undefined;
    });

    const chartOptions = computed((): ApexOptions => {
        return {
            chart: {
                type: 'area',
                stacked: false,
                height: props.height,
                zoom: {
                    type: 'x',
                    enabled: true,
                    allowMouseWheelZoom: true,
                    autoScaleYaxis: true,
                },
                toolbar: {
                    autoSelected: 'zoom',
                },
            },
            dataLabels: {
                enabled: true,
                offsetY: -6,
            },
            markers: {
                size: 4,
            },
            // on phones the toolbar would cover the title
            responsive: [{breakpoint: 600, options: {chart: {toolbar: {show: false}}}}],
            title: {
                text: t('DASHBOARD.CHART_BY_MONTH'),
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
                // counts: from zero, in whole numbers
                min: 0,
                tickAmount: smallMaximum.value,
                decimalsInFloat: 0,
            },
            xaxis: {
                // One tick per data point: a datetime axis spaces ticks evenly and can repeat a month.
                type: 'category',
                tickPlacement: 'on',
            },
            grid: {
                // Room for the first and last month labels, which are centred on the chart edges.
                padding: {left: 30, right: 40},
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
            name: t('DASHBOARD.VACANCIES_CREATED'),
            data: [] as {x: string, y: number}[],
        };

        const resumeSent = {
            name: t('DASHBOARD.RESUME_SENT'),
            data: [] as {x: string, y: number}[],
        };

        const deadLine = {
            name: t('DASHBOARD.DEADLINE'),
            data: [] as {x: string, y: number}[],
        };

        const months = _groupBy(props.items, (item: ResumeSentDashboardInfo) => formatDate(item.date, 'YYYY MMM'));

        _forEach(months, (items: ResumeSentDashboardInfo[], month: string) => {
            vacancies.data.push({x: month, y: _sumBy(items, 'vacancies')});
            resumeSent.data.push({x: month, y: _sumBy(items, 'resumeSent')});
            deadLine.data.push({x: month, y: _sumBy(items, 'deadLine')});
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
        margin: 0 auto;
    }
</style>
