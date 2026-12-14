<template>
    <div
        id="chart-dashboard-resume-sent-daily"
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
    import VueApexCharts from 'vue3-apexcharts';
    import type {ApexOptions} from 'apexcharts';
    import {computed, PropType} from 'vue';
    import ResumeSentDashboardInfo from '../../../../model/dashboard/ResumeSentDashboardInfo';
    import _forEach from 'lodash/forEach';
    import {formatDateUrl} from '../../../../utils/DateUtils';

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
                // Days with nothing sent get no label.
                formatter: (val: number) => val || '',
                background: {
                    enabled: true,
                },
            },
            markers: {
                size: 0,
            },
            // on phones the toolbar would cover the title
            responsive: [{breakpoint: 600, options: {chart: {toolbar: {show: false}}}}],
            title: {
                text: 'Resume Sent by Day',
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
                // No custom formatter: it makes the ticks evenly spaced instead of falling on whole days.
                labels: {
                    datetimeFormatter: {
                        year: 'yyyy',
                        month: 'yyyy MMM',
                        day: 'MMM dd',
                    },
                },
            },
            grid: {
                // Room for the labels at the chart edges.
                padding: {left: 20, right: 20},
            },
            tooltip: {
                shared: false,
                x: {
                    format: 'yyyy MMM dd',
                },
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
            data: [] as [string | null, number | null][],
        };

        const resumeSent = {
            name: 'Resume Sent',
            data: [] as [string | null, number | null][],
        };

        const deadLine = {
            name: 'Dead Line',
            data: [] as [string | null, number | null][],
        };

        _forEach(props.items, (item: ResumeSentDashboardInfo) => {
            vacancies.data.push([formatDateUrl(item.date), item.vacancies]);
            resumeSent.data.push([formatDateUrl(item.date), item.resumeSent]);
            deadLine.data.push([formatDateUrl(item.date), item.deadLine]);
        });

        return [
            //vacancies,
            resumeSent,
            //deadLine,
        ];
    });
</script>

<style>
    #chart-dashboard-resume-sent-daily {
        max-width: 100%;
        margin: 35px auto;
    }
</style>
