import {Dayjs} from 'dayjs';
import SourceInfo from './SourceInfo';

export default class SourceDetails extends SourceInfo {
    constructor(
        public readonly id: string,
        public readonly grabber: string | null,
        public readonly name: string | null,
        public readonly url: string | null,
        public readonly active: boolean | null,
        public readonly lastGrabbedAt: Dayjs | null = null,
        public readonly createdAt: Dayjs | null = null,
        public readonly description: string | null = null,
    ) {
        super(
            id,
            grabber,
            name,
            url,
            active,
            lastGrabbedAt,
            createdAt,
            description,
        );
    }
}
