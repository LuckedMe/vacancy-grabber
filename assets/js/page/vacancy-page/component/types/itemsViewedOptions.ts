import {translate} from '../../../../module/VueI18n';

export const itemsViewedFiltersOptions = () => [
    {value: '1', title: translate('VACANCY.VIEWED')},
    {value: '0', title: translate('VACANCY.NOT_VIEWED')},
];

export const itemsViewedFormOptions = () => [
    {value: true, title: translate('VACANCY.VIEWED')},
    {value: false, title: translate('VACANCY.NOT_VIEWED')},
];
