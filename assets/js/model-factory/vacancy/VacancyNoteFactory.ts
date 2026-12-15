import * as Yup from 'yup';
import {parseServerDate} from '../../utils/DateUtils';
import {InferType as YupInferType, object as YupObject} from 'yup';
import VacancyNote from '../../model/vacancy/VacancyNote';
import FactoryInterface from '../../types/FactoryInterface';

export const VacancyNoteValidator = {
    id: Yup.string().required(),
    text: Yup.string().required().nullable().transform((value, original) => (original === '' ? null : value)),
    // kept as sent: parseServerDate needs the server's own day
    day: Yup.string().required().nullable(),
};

export const VacancyNoteSchema = YupObject({
    id: VacancyNoteValidator.id,
    noted_at: VacancyNoteValidator.day,
    description: VacancyNoteValidator.text,
});

export default class VacancyNoteFactory implements FactoryInterface<VacancyNote> {
    supports(data: YupInferType<typeof VacancyNoteSchema>): boolean {
        try {
            VacancyNoteSchema.validateSync(data);

            return true;
        } catch (e) {
            console.error('VacancyNoteFactory:not:supports: ', e);
            return false;
        }
    }

    create(data: YupInferType<typeof VacancyNoteSchema>): VacancyNote {
        data = VacancyNoteSchema.validateSync(data);

        return new VacancyNote(
            data.id,
            data.noted_at ? parseServerDate(data.noted_at) : null,
            data.description as string | null,
        );
    }
}
