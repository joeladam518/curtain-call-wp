import {type FC, useState} from 'react';
import {Button, SelectControl, Spinner, TextControl} from '@wordpress/components';
import {__} from '@wordpress/i18n';
import {arrowDown, arrowUp, check as checkIcon, trash as trashIcon} from '@wordpress/icons';
import MemberType from '../../enums/MemberType';
import {isOrderEqual, normalizeOrder} from '../../utils/auto-title';
import {type RelationItem, type RelationRemovePayload, type RelationUpdatePayload} from './types';

export type RelationRowProps = {
    item: RelationItem;
    persistence: 'rest' | 'form';
    showReorder?: boolean;
    canMoveUp?: boolean;
    canMoveDown?: boolean;
    isPending?: boolean;
    hasOppositeTypeDuplicate?: boolean;
    onUpdate: (payload: RelationUpdatePayload) => Promise<void> | void;
    onRemove: (payload: RelationRemovePayload) => Promise<void> | void;
    onMoveUp?: () => void;
    onMoveDown?: () => void;
};

const TYPE_OPTIONS = [
    {label: __('Cast', 'curtain-call'), value: MemberType.Cast},
    {label: __('Crew', 'curtain-call'), value: MemberType.Crew},
];

function getInitials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return '?';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }

    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

const RelationRow: FC<RelationRowProps> = ({
    item,
    persistence,
    showReorder = false,
    canMoveUp = false,
    canMoveDown = false,
    isPending = false,
    hasOppositeTypeDuplicate = false,
    onUpdate,
    onRemove,
    onMoveUp,
    onMoveDown,
}) => {
    const syncKey = `${item.id}|${item.type}|${item.role}|${item.order}`;
    const [draft, setDraft] = useState<{
        baseKey: string;
        type: MemberType;
        role: string;
        order: string;
    } | null>(null);
    const [typeConflict, setTypeConflict] = useState<string | null>(null);
    const [justSavedKey, setJustSavedKey] = useState<string | null>(null);

    const activeDraft = draft && draft.baseKey === syncKey ? draft : null;
    const currentType = persistence === 'rest' && activeDraft ? activeDraft.type : item.type;
    const currentRole = persistence === 'rest' && activeDraft ? activeDraft.role : item.role;
    const currentOrder = persistence === 'rest' && activeDraft ? activeDraft.order : String(item.order);

    const isDirty = persistence === 'rest' && (
        currentType !== item.type ||
        currentRole.trim() !== item.role.trim() ||
        !isOrderEqual(currentOrder, item.order)
    );

    const showSavedBadge = persistence === 'rest' && !isDirty && !isPending && justSavedKey === syncKey;

    const updateDraft = (next: Partial<{type: MemberType; role: string; order: string}>) => {
        setTypeConflict(null);
        const nextType = next.type ?? currentType;
        const nextRole = next.role ?? currentRole;
        const nextOrder = next.order ?? currentOrder;

        if (persistence === 'form') {
            if (nextType !== item.type && hasOppositeTypeDuplicate) {
                setTypeConflict(
                    __('Already listed under the other type.', 'curtain-call')
                );
                return;
            }

            onUpdate({
                id: item.id,
                type: nextType,
                previousType: nextType !== item.type ? item.type : undefined,
                role: nextRole,
                order: normalizeOrder(nextOrder),
            });
            return;
        }

        setDraft({
            baseKey: syncKey,
            type: nextType,
            role: nextRole,
            order: nextOrder,
        });
    };

    const handleSave = async () => {
        if (!isDirty || isPending) {
            return;
        }

        if (currentType !== item.type && hasOppositeTypeDuplicate) {
            setTypeConflict(
                __('Already listed under the other type. Remove that entry first.', 'curtain-call')
            );
            return;
        }

        setTypeConflict(null);
        const nextNormalizedOrder = normalizeOrder(currentOrder);
        const expectedNextKey = `${item.id}|${currentType}|${currentRole.trim()}|${nextNormalizedOrder}`;

        await onUpdate({
            id: item.id,
            type: currentType,
            previousType: currentType !== item.type ? item.type : undefined,
            role: currentRole.trim(),
            order: nextNormalizedOrder,
        });

        setDraft(null);
        setJustSavedKey(expectedNextKey);
    };

    const handleRemove = async () => {
        if (isPending) {
            return;
        }

        await onRemove({id: item.id, type: item.type});
    };

    return (
        <tr className={`ccwp-relations-row${isPending ? ' is-pending' : ''}`}>
            <td className="ccwp-relations-cell ccwp-relations-cell--name">
                <div className="ccwp-relations-entity">
                    {item.thumbnailUrl
                        ? (
                            <img
                                src={item.thumbnailUrl}
                                alt=""
                                className="ccwp-relations-thumb"
                                width={32}
                                height={32}
                            />
                        )
                        : (
                            <span className="ccwp-relations-thumb ccwp-relations-thumb--placeholder" aria-hidden="true">
                                {getInitials(item.name)}
                            </span>
                        )}
                    <div className="ccwp-relations-entity-text">
                        {item.editUrl
                            ? (
                                <a
                                    href={item.editUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="ccwp-relations-entity-link"
                                >
                                    {item.name}
                                </a>
                            )
                            : <span className="ccwp-relations-entity-name">{item.name}</span>}
                        {item.subtitle && (
                            <span className="ccwp-relations-entity-subtitle">{item.subtitle}</span>
                        )}
                    </div>
                </div>
            </td>

            <td className="ccwp-relations-cell ccwp-relations-cell--type">
                <SelectControl
                    __next40pxDefaultSize
                    __nextHasNoMarginBottom
                    label={__('Type', 'curtain-call')}
                    hideLabelFromVision
                    value={currentType}
                    options={TYPE_OPTIONS}
                    disabled={isPending}
                    onChange={val => updateDraft({type: val as MemberType})}
                />
                {typeConflict && (
                    <span className="ccwp-field-error ccwp-relations-inline-error" role="alert">
                        {typeConflict}
                    </span>
                )}
            </td>

            <td className="ccwp-relations-cell ccwp-relations-cell--role">
                <TextControl
                    __next40pxDefaultSize
                    __nextHasNoMarginBottom
                    label={__('Role', 'curtain-call')}
                    hideLabelFromVision
                    value={currentRole}
                    placeholder={__('Role / Credit', 'curtain-call')}
                    disabled={isPending}
                    onChange={val => updateDraft({role: val})}
                />
            </td>

            <td className="ccwp-relations-cell ccwp-relations-cell--order">
                <div className="ccwp-relations-order-controls">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        type="number"
                        label={__('Order', 'curtain-call')}
                        hideLabelFromVision
                        value={currentOrder}
                        disabled={isPending}
                        onChange={val => updateDraft({order: val})}
                    />
                    {showReorder && (
                        <div className="ccwp-relations-reorder-buttons">
                            <Button
                                type="button"
                                size="small"
                                icon={arrowUp}
                                label={__('Move up', 'curtain-call')}
                                disabled={isPending || !canMoveUp}
                                onClick={onMoveUp}
                            />
                            <Button
                                type="button"
                                size="small"
                                icon={arrowDown}
                                label={__('Move down', 'curtain-call')}
                                disabled={isPending || !canMoveDown}
                                onClick={onMoveDown}
                            />
                        </div>
                    )}
                </div>
            </td>

            <td className="ccwp-relations-cell ccwp-relations-cell--actions">
                <div className="ccwp-relations-row-actions">
                    {isPending && <Spinner />}
                    {persistence === 'rest' && (
                        <Button
                            type="button"
                            variant={isDirty ? 'primary' : 'secondary'}
                            size="small"
                            disabled={!isDirty || isPending}
                            onClick={() => void handleSave()}
                        >
                            {__('Save', 'curtain-call')}
                        </Button>
                    )}
                    {showSavedBadge && (
                        <span className="ccwp-relations-saved-badge" aria-live="polite">
                            {checkIcon}
                            <span>{__('Saved', 'curtain-call')}</span>
                        </span>
                    )}
                    <Button
                        type="button"
                        variant="tertiary"
                        size="small"
                        isDestructive
                        icon={trashIcon}
                        label={__('Remove', 'curtain-call')}
                        disabled={isPending}
                        onClick={() => void handleRemove()}
                    />
                </div>
            </td>
        </tr>
    );
};

RelationRow.displayName = 'RelationRow';

export default RelationRow;
