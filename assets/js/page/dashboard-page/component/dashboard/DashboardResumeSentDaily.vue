<template>
    <div
        class="chart-dashboard-resume-sent-daily"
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
    import {formatDateUrl} from '../../../../utils/DateUtils';

    const {t} = useI18n();
    const props = defineProps({
        height: {type: [Number], default: 350},
        title: {type: String, required: true},
        // only the last days, up to the last entry; without it, the whole history
        days: {type: Number, default: undefined},
        items: {
            type: Array as PropType<ResumeSentDashboardInfo[]>,
            required: true,
        },
    });

    // one entry per day, oldest first
    const shownItems = computed(() => props.days ? props.items.slice(-props.days) : props.items);

    // Without Ctrl (Cmd on macOS) the event never reaches the chart, so the page scrolls as usual.
    const zoomOnlyWithCtrl = (event: MouseEvent) => {
        if (!event.ctrlKey && !event.metaKey) {
            event.stopPropagation();
        }
    };

    // set only while the history is shorter than the axis: its days, or two weeks
    const shortHistoryStart = computed((): number | undefined => {
        const first = formatDateUrl(shownItems.value[0]?.date);
        const last = formatDateUrl(shownItems.value[shownItems.value.length - 1]?.date);

        if (!first || !last) {
            return undefined;
        }

        const min = Date.parse(last) - ((props.days ?? 14) - 1) * 24 * 60 * 60 * 1000;

        return Date.parse(first) > min ? min : undefined;
    });

    // with a few sent resumes one tick each, otherwise the chart picks round numbers itself
    const smallMaximum = computed((): number | undefined => {
        const max = Math.max(...shownItems.value.map(item => item.resumeSent ?? 0), 1);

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
                // Days with nothing sent get no label.
                formatter: (val: number) => val || '',
                background: {
                    enabled: true,
                },
            },
            markers: {
                size: 0,
            },
            // on phones the toolbar would cover the title, and a label per day of a long history would cover the chart
            responsive: [{breakpoint: 600, options: {chart: {toolbar: {show: false}}, dataLabels: {enabled: props.days !== undefined}}}],
            title: {
                text: props.title,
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
                type: 'datetime',
                // at least two weeks wide: with fewer days the ticks would be hours
                min: shortHistoryStart.value,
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
            name: t('DASHBOARD.VACANCIES_CREATED'),
            data: [] as [string | null, number | null][],
        };

        const resumeSent = {
            name: t('DASHBOARD.RESUME_SENT'),
            data: [] as [string | null, number | null][],
        };

        const deadLine = {
            name: t('DASHBOARD.DEADLINE'),
            data: [] as [string | null, number | null][],
        };

        _forEach(shownItems.value, (item: ResumeSentDashboardInfo) => {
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
    .chart-dashboard-resume-sent-daily {
        max-width: 100%;
        margin: 0 auto;
    }
</style>
