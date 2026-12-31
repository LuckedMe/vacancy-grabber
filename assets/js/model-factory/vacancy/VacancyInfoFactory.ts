import * as Yup from 'yup';
import dayjs from 'dayjs';
import {parseServerDate} from '../../utils/DateUtils';
import {InferType as YupInferType, object as YupObject} from 'yup';
import VacancyInfo from '../../model/vacancy/VacancyInfo';
import FactoryInterface from '../../types/FactoryInterface';

export const VacancyInfoValidator = {
    id: Yup.string().required(),
    text: Yup.string().required().nullable().transform((value, original) => (original === '' ? null : value)),
    url: Yup.string().required().url().nullable().transform((value, original) => (original === '' ? null : value)),
    boolean: Yup.boolean().required(),
    date: Yup.date().required().nullable(),
    // kept as sent: parseServerDate needs the server's own day
    day: Yup.string().required().nullable(),
    number: Yup.number().required().nullable(),
};

export const VacancyInfoSchema = YupObject({
    id: VacancyInfoValidator.id,
    title: VacancyInfoValidator.text,
    description: VacancyInfoValidator.text,
    external_id: VacancyInfoValidator.text,
    url: VacancyInfoValidator.url,
    salary: VacancyInfoValidator.text,
    source_id: VacancyInfoValidator.text,
    source_name: VacancyInfoValidator.text,
    source_url: VacancyInfoValidator.url,
    company_id: VacancyInfoValidator.text,
    company_name: VacancyInfoValidator.text,
    company_notes_count: VacancyInfoValidator.number,
    status: VacancyInfoValidator.text,
    notes_count: VacancyInfoValidator.number,
    viewed: VacancyInfoValidator.boolean,
    resume_sent_at: VacancyInfoValidator.day,
    dead_line_at: VacancyInfoValidator.day,
    created_at: VacancyInfoValidator.date,
});

export default class VacancyInfoFactory implements FactoryInterface<VacancyInfo> {
    supports(data: YupInferType<typeof VacancyInfoSchema>): boolean {
        try {
            VacancyInfoSchema.validateSync(data);

            return true;
        } catch (e) {
            console.error('VacancyInfoFactory:not:supports: ', e);
            return false;
        }
    }

    create(data: YupInferType<typeof VacancyInfoSchema>): VacancyInfo {
        data = VacancyInfoSchema.validateSync(data);

        return new VacancyInfo(
            data.id,
            data.title as string | null,
            data.description as string | null,
            data.external_id as string | null,
            data.url as string | null,
            data.salary as string | null,
            data.source_id as string | null,
            data.source_name as string | null,
            data.source_url as string | null,
            data.company_id as string | null,
            data.company_name as string | null,
            data.company_notes_count as number | null,
            data.status as string | null,
            data.notes_count as number | null,
            data.viewed as boolean | true,
            data.resume_sent_at ? parseServerDate(data.resume_sent_at) : null,
            data.dead_line_at ? parseServerDate(data.dead_line_at) : null,
            data.created_at ? dayjs(data.created_at) : null,
        );
    }
}
