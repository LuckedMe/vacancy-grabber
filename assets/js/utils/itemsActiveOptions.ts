import {translate} from '../module/VueI18n';

export const itemsActiveFiltersOptions = () => [
    {value: '1', title: translate('SOURCE.ACTIVE')},
    {value: '0', title: translate('SOURCE.INACTIVE')},
];

export const itemsActiveFormOptions = () => [
    {value: true, title: translate('SOURCE.ACTIVE')},
    {value: false, title: translate('SOURCE.INACTIVE')},
];
