import {type FC, useCallback, useState} from 'react';
import MemberType from '../../enums/MemberType';
import {type CastCrewProduction} from '../../types/metaboxes';
import {extractDateYear} from '../../utils/auto-title';
import RelationsPanel from '../RelationsPanel';
import {
    type RelationAttachPayload,
    type RelationItem,
    type RelationOption,
    type RelationRemovePayload,
    type RelationUpdatePayload,
} from '../RelationsPanel/types';

export type CastCrewProductionsMetaboxProps = {
    castCrewId: number | null;
    options: RelationOption[];
    productions: CastCrewProduction[];
};

function toRelationItems(productions: CastCrewProduction[]): RelationItem[] {
    return productions.map(prod => ({
        id: Number(prod.ID),
        name: prod.name || `#${prod.ID}`,
        subtitle: extractDateYear(prod.dateStart) ?? null,
        type: prod.type || MemberType.Cast,
        role: prod.role ?? '',
        order: Number(prod.order) || 0,
        thumbnailUrl: prod.thumbnailUrl ?? null,
        editUrl: prod.editUrl ?? null,
    }));
}

const CastCrewProductionsMetabox: FC<CastCrewProductionsMetaboxProps> = ({
    options,
    productions,
}) => {
    const [items, setItems] = useState<RelationItem[]>(() => toRelationItems(productions));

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

    return (
        <div className="ccwp-react-metabox">
            <RelationsPanel
                mode="cast_crew"
                persistence="form"
                items={items}
                options={options}
                onAttach={handleAttach}
                onUpdate={handleUpdate}
                onRemove={handleRemove}
            />
        </div>
    );
};

CastCrewProductionsMetabox.displayName = 'CastCrewProductionsMetabox';

export default CastCrewProductionsMetabox;
