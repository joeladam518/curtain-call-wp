import {type FC, useCallback, useState} from 'react';
import MemberType from '../../enums/MemberType';
import {type ProductionCastCrew} from '../../types/metaboxes';
import RelationsPanel from '../RelationsPanel';
import {
    type RelationAttachPayload,
    type RelationItem,
    type RelationOption,
    type RelationRemovePayload,
    type RelationReorderPayload,
    type RelationUpdatePayload,
} from '../RelationsPanel/types';

export type ProductionCastCrewMetaboxProps = {
    productionId: number | null;
    options: RelationOption[];
    cast: ProductionCastCrew<MemberType.Cast>[];
    crew: ProductionCastCrew<MemberType.Crew>[];
};

function toRelationItems(
    cast: ProductionCastCrew<MemberType.Cast>[],
    crew: ProductionCastCrew<MemberType.Crew>[]
): RelationItem[] {
    const mapMember = (member: ProductionCastCrew, fallbackType: MemberType): RelationItem => ({
        id: Number(member.ID),
        name: member.fullName || `#${member.ID}`,
        type: member.type || fallbackType,
        role: member.role ?? '',
        order: Number(member.order) || 0,
        thumbnailUrl: member.thumbnailUrl ?? null,
        editUrl: member.editUrl ?? null,
    });

    return [
        ...cast.map(member => mapMember(member, MemberType.Cast)),
        ...crew.map(member => mapMember(member, MemberType.Crew)),
    ];
}

const ProductionCastCrewMetabox: FC<ProductionCastCrewMetaboxProps> = ({
    options,
    cast,
    crew,
}) => {
    const [items, setItems] = useState<RelationItem[]>(() => toRelationItems(cast, crew));

    const handleAttach = useCallback((payload: RelationAttachPayload) => {
        const optionLabel = options.find(opt => opt.value === String(payload.id))?.label ?? `#${payload.id}`;

        setItems(current => [
            ...current,
            {
                id: payload.id,
                name: optionLabel,
                type: payload.type,
                role: payload.role,
                order: payload.order,
            },
        ]);
    }, [options]);

    const handleUpdate = useCallback((payload: RelationUpdatePayload) => {
        const matchType = payload.previousType ?? payload.type;

        setItems(current => current.map((item) => {
            if (item.id === payload.id && item.type === matchType) {
                return {
                    ...item,
                    type: payload.type,
                    role: payload.role,
                    order: payload.order,
                };
            }

            return item;
        }));
    }, []);

    const handleRemove = useCallback((payload: RelationRemovePayload) => {
        setItems(current => current.filter(item => !(item.id === payload.id && item.type === payload.type)));
    }, []);

    const handleReorder = useCallback((payload: RelationReorderPayload) => {
        setItems((current) => {
            const otherTypeItems = current.filter(item => item.type !== payload.type);

            return payload.type === MemberType.Cast
                ? [...payload.orderedItems, ...otherTypeItems]
                : [...otherTypeItems, ...payload.orderedItems];
        });
    }, []);

    return (
        <div className="ccwp-react-metabox">
            <RelationsPanel
                mode="production"
                persistence="form"
                items={items}
                options={options}
                onAttach={handleAttach}
                onUpdate={handleUpdate}
                onRemove={handleRemove}
                onReorder={handleReorder}
            />
        </div>
    );
};

ProductionCastCrewMetabox.displayName = 'ProductionCastCrewMetabox';

export default ProductionCastCrewMetabox;
