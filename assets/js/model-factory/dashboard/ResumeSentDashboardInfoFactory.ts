import * as Yup from 'yup';
import {parseServerDate} from '../../utils/DateUtils';
import {InferType as YupInferType, object as YupObject} from 'yup';
import ResumeSentDashboardInfo from '../../model/dashboard/ResumeSentDashboardInfo';
import FactoryInterface from '../../types/FactoryInterface';

export const ResumeSentDashboardInfoValidator = {
    // kept as sent: parseServerDate needs the server's own day
    day: Yup.string().required().nullable(),
    number: Yup.number().required().nullable(),
};

export const ResumeSentDashboardInfoSchema = YupObject({
    date: ResumeSentDashboardInfoValidator.day,
    vacancies: ResumeSentDashboardInfoValidator.number,
    resume_sent: ResumeSentDashboardInfoValidator.number,
    dead_line: ResumeSentDashboardInfoValidator.number,
});

export default class ResumeSentDashboardInfoFactory implements FactoryInterface<ResumeSentDashboardInfo> {
    supports(data: YupInferType<typeof ResumeSentDashboardInfoSchema>): boolean {
        try {
            ResumeSentDashboardInfoSchema.validateSync(data);

            return true;
        } catch (e) {
            console.error('SentResumeToAllResumeZoomableInfoFactory:not:supports: ', e);
            return false;
        }
    }

    create(data: YupInferType<typeof ResumeSentDashboardInfoSchema>): ResumeSentDashboardInfo {
        data = ResumeSentDashboardInfoSchema.validateSync(data);

        return new ResumeSentDashboardInfo(
            parseServerDate(data.date as string),
            data.vacancies as number,
            data.resume_sent as number,
            data.dead_line as number,
        );
    }
}
