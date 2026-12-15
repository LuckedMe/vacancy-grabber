import {translate} from '../../../../module/VueI18n';

export const itemsIsResumeStatusOptions = () => [
    {value: 'pending', title: translate('VACANCY.STATUS.PENDING')},
    {value: 'in-progress', title: translate('VACANCY.STATUS.IN_PROGRESS')},
    {value: 'done', title: translate('VACANCY.STATUS.DONE')},
];
