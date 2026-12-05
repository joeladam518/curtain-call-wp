import {type FC, type KeyboardEvent, useMemo, useState} from 'react';
import {Button, ComboboxControl, Notice, SelectControl, Spinner, TextControl} from '@wordpress/components';
import {__, sprintf} from '@wordpress/i18n';
import MemberType from '../../enums/MemberType';
import {normalizeOrder} from '../../utils/auto-title';
import RelationRow from './RelationRow';
import {
    type RelationAttachPayload,
    type RelationItem,
    type RelationOption,
    type RelationRemovePayload,
    type RelationReorderPayload,
    type RelationUpdatePayload,
} from './types';

export type RelationsPanelProps = {
    mode: 'production' | 'cast_crew';
    items: RelationItem[];
    options: RelationOption[];
    persistence: 'rest' | 'form';
    isLoading?: boolean;
    isAttaching?: boolean;
    isUnsavedPost?: boolean;
    error?: string | null;
    pendingKeys?: Record<string, boolean>;
    getRowPendingKey?: (item: RelationItem) => string;
    onAttach: (payload: RelationAttachPayload) => Promise<void> | void;
    onUpdate: (payload: RelationUpdatePayload) => Promise<void> | void;
    onRemove: (payload: RelationRemovePayload) => Promise<void> | void;
    onReorder?: (payload: RelationReorderPayload) => Promise<void> | void;
};

const TYPE_OPTIONS = [
    {label: __('Cast', 'curtain-call'), value: MemberType.Cast},
    {label: __('Crew', 'curtain-call'), value: MemberType.Crew},
];

function getNextOrder(items: RelationItem[], type: MemberType): number {
    const matching = items.filter(item => item.type === type);
    if (matching.length === 0) {
        return 1;
    }

    const maxOrder = matching.reduce((max, item) => Math.max(max, normalizeOrder(item.order)), 0);

    return maxOrder + 1;
}

function buildReorderedList(
    sectionItems: RelationItem[],
    fromIndex: number,
    toIndex: number
): {orderedItems: RelationItem[]; changedItems: RelationItem[]} {
    const next = [...sectionItems];
    const [moved] = next.splice(fromIndex, 1);
    next.splice(toIndex, 0, moved);

    const normalized = next.map((item, idx) => ({
        ...item,
        order: idx + 1,
    }));

    const changedItems = normalized.filter((item) => {
        const original = sectionItems.find(orig => orig.id === item.id && orig.type === item.type);

        return !original || original.order !== item.order;
    });

    return {orderedItems: normalized, changedItems};
}

const RelationsPanel: FC<RelationsPanelProps> = ({
    mode,
    items,
    options,
    persistence,
    isLoading = false,
    isAttaching = false,
    isUnsavedPost = false,
    error = null,
    pendingKeys = {},
    getRowPendingKey,
    onAttach,
    onUpdate,
    onRemove,
    onReorder,
}) => {
    const [selectedValue, setSelectedValue] = useState<string>('');
    const [selectedType, setSelectedType] = useState<MemberType>(MemberType.Cast);
    const [roleInput, setRoleInput] = useState<string>('');
    const [customOrderOverride, setCustomOrderOverride] = useState<string | null>(null);
    const [addError, setAddError] = useState<string | null>(null);

    const suggestedOrder = useMemo(
        () => String(getNextOrder(items, selectedType)),
        [items, selectedType]
    );
    const orderInput = customOrderOverride ?? suggestedOrder;

    const castItems = useMemo(
        () => items.filter(item => item.type === MemberType.Cast),
        [items]
    );
    const crewItems = useMemo(
        () => items.filter(item => item.type === MemberType.Crew),
        [items]
    );

    const hasRelation = (id: number, type: MemberType): boolean => (
        items.some(item => item.id === id && item.type === type)
    );

    const handleTypeSelectChange = (value: string) => {
        setSelectedType(value as MemberType);
        setCustomOrderOverride(null);
        setAddError(null);
    };

    const handleAttach = async () => {
        if (isUnsavedPost || isAttaching) {
            return;
        }

        const parsedId = Number.parseInt(selectedValue, 10);
        if (!parsedId || Number.isNaN(parsedId)) {
            setAddError(
                mode === 'production'
                    ? __('Select a cast or crew member to add.', 'curtain-call')
                    : __('Select a production to add.', 'curtain-call')
            );
            return;
        }

        if (hasRelation(parsedId, selectedType)) {
            const optionLabel = options.find(opt => opt.value === selectedValue)?.label ??
                __('This entry', 'curtain-call');
            const currentLabel = selectedType === MemberType.Cast
                ? __('Cast', 'curtain-call')
                : __('Crew', 'curtain-call');
            const otherLabel = selectedType === MemberType.Cast
                ? __('Crew', 'curtain-call')
                : __('Cast', 'curtain-call');

            setAddError(
                sprintf(
                    /* translators: 1: person or production name, 2: current type, 3: alternate type */
                    __('%1$s is already listed under %2$s. Choose %3$s to add a second credit.', 'curtain-call'),
                    optionLabel,
                    currentLabel,
                    otherLabel
                )
            );
            return;
        }

        setAddError(null);

        await onAttach({
            id: parsedId,
            type: selectedType,
            role: roleInput.trim(),
            order: normalizeOrder(orderInput),
        });

        setSelectedValue('');
        setRoleInput('');
        setCustomOrderOverride(null);
    };

    const handleAddKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        if (event.key === 'Enter' && selectedValue) {
            const target = event.target as HTMLElement | null;
            if (target && target.tagName === 'INPUT' && target.getAttribute('role') !== 'combobox') {
                event.preventDefault();
                void handleAttach();
            }
        }
    };

    const handleMove = (sectionItems: RelationItem[], type: MemberType, fromIndex: number, toIndex: number) => {
        if (!onReorder || toIndex < 0 || toIndex >= sectionItems.length) {
            return;
        }

        const {orderedItems, changedItems} = buildReorderedList(sectionItems, fromIndex, toIndex);
        void onReorder({type, orderedItems, changedItems});
    };

    const renderTable = (sectionItems: RelationItem[], showReorder: boolean, emptyText: string) => {
        if (sectionItems.length === 0) {
            return <p className="ccwp-relations-empty">{emptyText}</p>;
        }

        return (
            <div className="ccwp-relations-table-wrap">
                <table className="ccwp-relations-table">
                    <thead>
                        <tr>
                            <th scope="col">
                                {mode === 'production'
                                    ? __('Name', 'curtain-call')
                                    : __('Production', 'curtain-call')}
                            </th>
                            <th scope="col">{__('Type', 'curtain-call')}</th>
                            <th scope="col">{__('Role', 'curtain-call')}</th>
                            <th scope="col">{__('Order', 'curtain-call')}</th>
                            <th scope="col">{__('Actions', 'curtain-call')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {sectionItems.map((item, idx) => {
                            const oppositeType = item.type === MemberType.Cast
                                ? MemberType.Crew
                                : MemberType.Cast;
                            const rowKey = getRowPendingKey
                                ? getRowPendingKey(item)
                                : `${item.id}:${item.type}`;

                            return (
                                <RelationRow
                                    key={`${item.id}-${item.type}`}
                                    item={item}
                                    persistence={persistence}
                                    showReorder={showReorder}
                                    canMoveUp={idx > 0}
                                    canMoveDown={idx < sectionItems.length - 1}
                                    isPending={Boolean(pendingKeys[rowKey])}
                                    hasOppositeTypeDuplicate={hasRelation(item.id, oppositeType)}
                                    onUpdate={onUpdate}
                                    onRemove={onRemove}
                                    onMoveUp={() => handleMove(sectionItems, item.type, idx, idx - 1)}
                                    onMoveDown={() => handleMove(sectionItems, item.type, idx, idx + 1)}
                                />
                            );
                        })}
                    </tbody>
                </table>
            </div>
        );
    };

    const renderHiddenInputs = () => {
        if (persistence !== 'form') {
            return null;
        }

        if (mode === 'production') {
            return (
                <>
                    {castItems.map((item, index) => (
                        <div key={`hidden-cast-${item.id}`}>
                            <input
                                type="hidden"
                                name={`ccwp_add_cast_to_production[${index}][cast_and_crew_id]`}
                                value={item.id}
                            />
                            <input
                                type="hidden"
                                name={`ccwp_add_cast_to_production[${index}][role]`}
                                value={item.role}
                            />
                            <input
                                type="hidden"
                                name={`ccwp_add_cast_to_production[${index}][custom_order]`}
                                value={item.order}
                            />
                        </div>
                    ))}
                    {crewItems.map((item, index) => (
                        <div key={`hidden-crew-${item.id}`}>
                            <input
                                type="hidden"
                                name={`ccwp_add_crew_to_production[${index}][cast_and_crew_id]`}
                                value={item.id}
                            />
                            <input
                                type="hidden"
                                name={`ccwp_add_crew_to_production[${index}][role]`}
                                value={item.role}
                            />
                            <input
                                type="hidden"
                                name={`ccwp_add_crew_to_production[${index}][custom_order]`}
                                value={item.order}
                            />
                        </div>
                    ))}
                </>
            );
        }

        return (
            <>
                {castItems.map((item, index) => (
                    <div key={`hidden-cast-${item.id}`}>
                        <input
                            type="hidden"
                            name={`ccwp_add_productions_to_cast[${index}][production_id]`}
                            value={item.id}
                        />
                        <input
                            type="hidden"
                            name={`ccwp_add_productions_to_cast[${index}][role]`}
                            value={item.role}
                        />
                        <input
                            type="hidden"
                            name={`ccwp_add_productions_to_cast[${index}][custom_order]`}
                            value={item.order}
                        />
                    </div>
                ))}
                {crewItems.map((item, index) => (
                    <div key={`hidden-crew-${item.id}`}>
                        <input
                            type="hidden"
                            name={`ccwp_add_productions_to_crew[${index}][production_id]`}
                            value={item.id}
                        />
                        <input
                            type="hidden"
                            name={`ccwp_add_productions_to_crew[${index}][role]`}
                            value={item.role}
                        />
                        <input
                            type="hidden"
                            name={`ccwp_add_productions_to_crew[${index}][custom_order]`}
                            value={item.order}
                        />
                    </div>
                ))}
            </>
        );
    };

    const comboboxLabel = mode === 'production'
        ? __('Cast or Crew Member', 'curtain-call')
        : __('Production', 'curtain-call');
    const attachButtonLabel = persistence === 'rest'
        ? __('Attach', 'curtain-call')
        : __('Add', 'curtain-call');

    return (
        <div className="ccwp-relations-panel">
            {isUnsavedPost && (
                <Notice status="info" isDismissible={false}>
                    {mode === 'production'
                        ? __('Save a draft of this production before attaching Cast & Crew.', 'curtain-call')
                        : __('Save a draft of this profile before attaching Productions.', 'curtain-call')}
                </Notice>
            )}

            {error && (
                <Notice status="error" isDismissible={false}>
                    {error}
                </Notice>
            )}

            <div className="ccwp-relations-add-bar" onKeyDown={handleAddKeyDown}>
                <div className="ccwp-relations-add-field ccwp-relations-add-field--select">
                    <ComboboxControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={comboboxLabel}
                        value={selectedValue}
                        options={options}
                        onChange={(val) => {
                            setSelectedValue(val ?? '');
                            setAddError(null);
                        }}
                    />
                </div>

                <div className="ccwp-relations-add-field ccwp-relations-add-field--type">
                    <SelectControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={__('Type', 'curtain-call')}
                        value={selectedType}
                        options={TYPE_OPTIONS}
                        disabled={isUnsavedPost || isAttaching}
                        onChange={handleTypeSelectChange}
                    />
                </div>

                <div className="ccwp-relations-add-field ccwp-relations-add-field--role">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        label={__('Role', 'curtain-call')}
                        value={roleInput}
                        placeholder={__('e.g. Hamlet, Director', 'curtain-call')}
                        disabled={isUnsavedPost || isAttaching}
                        onChange={setRoleInput}
                    />
                </div>

                <div className="ccwp-relations-add-field ccwp-relations-add-field--order">
                    <TextControl
                        __next40pxDefaultSize
                        __nextHasNoMarginBottom
                        type="number"
                        label={__('Order', 'curtain-call')}
                        value={orderInput}
                        disabled={isUnsavedPost || isAttaching}
                        onChange={setCustomOrderOverride}
                    />
                </div>

                <div className="ccwp-relations-add-action">
                    <Button
                        type="button"
                        variant="primary"
                        disabled={isUnsavedPost || isAttaching || !selectedValue}
                        isBusy={isAttaching}
                        onClick={() => void handleAttach()}
                    >
                        {attachButtonLabel}
                    </Button>
                </div>
            </div>

            {addError && (
                <p className="ccwp-field-error ccwp-relations-add-error" role="alert">
                    {addError}
                </p>
            )}

            {isLoading
                ? (
                    <div className="ccwp-relations-loading">
                        <Spinner />
                        <span>{__('Loading relationships…', 'curtain-call')}</span>
                    </div>
                )
                : mode === 'production'
                    ? (
                        <div className="ccwp-relations-sections">
                            <section className="ccwp-relations-section">
                                <h4 className="ccwp-relations-section-heading">
                                    {sprintf(
                                        /* translators: %d: number of cast members */
                                        __('Cast (%d)', 'curtain-call'),
                                        castItems.length
                                    )}
                                </h4>
                                {renderTable(
                                    castItems,
                                    Boolean(onReorder),
                                    __('No cast members attached yet.', 'curtain-call')
                                )}
                            </section>

                            <section className="ccwp-relations-section">
                                <h4 className="ccwp-relations-section-heading">
                                    {sprintf(
                                        /* translators: %d: number of crew members */
                                        __('Crew (%d)', 'curtain-call'),
                                        crewItems.length
                                    )}
                                </h4>
                                {renderTable(
                                    crewItems,
                                    Boolean(onReorder),
                                    __('No crew members attached yet.', 'curtain-call')
                                )}
                            </section>
                        </div>
                    )
                    : (
                        <div className="ccwp-relations-sections">
                            {renderTable(
                                items,
                                false,
                                __('No productions attached yet.', 'curtain-call')
                            )}
                        </div>
                    )}

            {renderHiddenInputs()}
        </div>
    );
};

RelationsPanel.displayName = 'RelationsPanel';

export default RelationsPanel;
