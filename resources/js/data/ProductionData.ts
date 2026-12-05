import {ProductionEntity} from '../types/production';

type ProductionDataProps = {
    editUrl?: string | null;
    endDate?: string | null;
    id?: string | number | null;
    memberType?: string | null;
    name?: string | null;
    order?: string | number | null;
    role?: string | null;
    showTimes?: string | null;
    startDate?: string | null;
    thumbnailUrl?: string | null;
    ticketUrl?: string | null;
    venue?: string | null;
};

export default class ProductionData {
    public editUrl: string | null;
    public endDate: string | null;
    public id: string | number | null;
    public memberType: string | null;
    public name: string | null;
    public order: number | null;
    public role: string | null;
    public showTimes: string | null;
    public startDate: string | null;
    public thumbnailUrl: string | null;
    public ticketUrl: string | null;
    public venue: string | null;

    constructor(props: ProductionDataProps) {
        this.id = props.id ?? null;
        this.name = props.name ?? null;
        this.endDate = props.endDate ?? null;
        this.startDate = props.startDate ?? null;
        this.showTimes = props.showTimes ?? null;
        this.ticketUrl = props.ticketUrl ?? null;
        this.venue = props.venue ?? null;
        this.memberType = props.memberType ?? null;
        this.role = props.role ?? null;
        this.order = typeof props.order === 'number' || typeof props.order === 'string'
            ? (parseInt(String(props.order), 10) || 0)
            : null;
        this.thumbnailUrl = props.thumbnailUrl ?? null;
        this.editUrl = props.editUrl ?? null;
    }

    public static fromRecord(record: Record<string, unknown>): ProductionData {
        const editUrl = (record?.editUrl || record?.edit_url) as string | null | undefined;
        const endDate = (record?.endDate || record?.dateEnd) as string | null | undefined;
        const id = (record?.id || record?.ID) as string | number | null | undefined;
        const name = record?.name as string | null | undefined;
        const showTimes = record?.showTimes as string | null | undefined;
        const startDate = (record?.startDate || record?.dateStart) as string | null | undefined;
        const thumbnailUrl = (record?.thumbnailUrl || record?.thumbnail_url) as string | null | undefined;
        const ticketUrl = record?.ticketUrl as string | null | undefined;
        const venue = record?.venue as string | null | undefined;
        const memberType = record?.memberType as string | null | undefined;
        const type = record?.type as string | null | undefined;
        const role = record?.role as string | null | undefined;
        const order = record?.order as string | number | null | undefined;

        return new ProductionData({
            editUrl: editUrl || null,
            endDate: endDate || null,
            id: id || null,
            memberType: memberType || type || null,
            name: name || null,
            order: order ?? null,
            role: role || null,
            showTimes: showTimes || null,
            startDate: startDate || null,
            thumbnailUrl: thumbnailUrl || null,
            ticketUrl: ticketUrl || null,
            venue: venue || null,
        });
    }

    public static fromEntity(entity: ProductionEntity): ProductionData {
        const metaName = entity?.meta?._ccwp_production_name || null;
        const title = entity.title?.raw || null;

        return new ProductionData({
            endDate: entity?.meta?._ccwp_production_date_end || null,
            id: entity?.id || null,
            name: metaName ?? title ?? null,
            showTimes: entity?.meta?._ccwp_production_show_times || null,
            startDate: entity?.meta?._ccwp_production_date_start || null,
            ticketUrl: entity?.meta?._ccwp_production_ticket_url || null,
            venue: entity?.meta?._ccwp_production_venue || null,
        });
    }
}
