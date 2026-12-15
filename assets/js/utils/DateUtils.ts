import dayjs, {Dayjs} from 'dayjs';

const FORMAT_DATE_VIEW = 'YYYY MMM DD';
const FORMAT_DATE_URL = 'YYYY-MM-DD';

const FORMAT_DATE_TIME_VIEW = 'YYYY MMM DD HH:mm';
const FORMAT_DATE_TIME_URL = 'YYYY-MM-DDTHH:mm';

// The API sends a calendar date (resume sent, dead line, noted, a dashboard day) as midnight in the server's
// timezone. It keeps that day in every browser; a moment with a time is shown in the browser's own timezone.
export const parseServerDate = (value: string): Dayjs => {
    const day = /^(\d{4}-\d{2}-\d{2})T00:00:00(\.0+)?(Z|[+-]\d{2}:\d{2})$/.exec(value);

    return dayjs(day ? day[1] : value);
};

export const formatDate = (
    value: Dayjs | null | undefined,
    format = FORMAT_DATE_VIEW,
): string | null => {
    return value ? value.format(format) : null;
};
export const formatDateUrl = (
    value: Dayjs | null | undefined,
    format = FORMAT_DATE_URL,
): string | null => {
    return value ? value.format(format) : null;
};


export const formatDateTime = (
    value: Dayjs | null | undefined,
    format = FORMAT_DATE_TIME_VIEW,
): string | null => {
    return value ? value.format(format) : null;
};

export const formatDateTimeUrl = (
    value: Dayjs | null | undefined,
    format = FORMAT_DATE_TIME_URL,
): string | null => {
    return value ? value.format(format) : null;
};
