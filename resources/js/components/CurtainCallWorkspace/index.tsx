import {type FC, useCallback, useEffect, useMemo, useRef, useState} from 'react';
import {createPortal} from 'react-dom';
import {Button} from '@wordpress/components';
import {store as coreStore, useEntityProp} from '@wordpress/core-data';
import {useDispatch, useSelect} from '@wordpress/data';
import {PluginMoreMenuItem, store as editorStore} from '@wordpress/editor';
import {__, sprintf} from '@wordpress/i18n';
import {chevronDown, chevronUp} from '@wordpress/icons';
import CastCrewData from '../../data/CastCrewData';
import ProductionData from '../../data/ProductionData';
import MemberType from '../../enums/MemberType';
import PostType from '../../enums/PostType';
import TheatreCurtains from '../../icons/TheatreCurtains';
import relationsStore, {
    getRelationPendingKey,
    type RelationsStoreSelectors,
    useDispatch as useRelationsDispatch,
} from '../../stores/relations-store';
import {type CastCrewEntity} from '../../types/cast-and-crew';
import {type ProductionEntity} from '../../types/production';
import {
    buildCastCrewTitle,
    buildProductionTitle,
    extractDateYear,
    isValidFormattedDate,
} from '../../utils/auto-title';
import {dateToFormat} from '../../utils/dates';
import CastCrewDetailsForm, {type CastCrewDetailsValues} from '../CastCrewDetailsForm';
import ProductionDetailsForm, {type ProductionDetailsValues} from '../ProductionDetailsForm';
import RelationsPanel from '../RelationsPanel';
import {
    type RelationAttachPayload,
    type RelationItem,
    type RelationOption,
    type RelationRemovePayload,
    type RelationReorderPayload,
    type RelationUpdatePayload,
} from '../RelationsPanel/types';

type WorkspaceTab = 'details' | 'relations';

function findOrCreateWorkspacePortal(): HTMLElement | null {
    const existing = document.getElementById('ccwp-workspace-portal');
    if (existing) {
        return existing;
    }

    const contentRegion =
        document.querySelector('.interface-interface-skeleton__content') ||
        document.querySelector('.edit-post-layout__content');

    if (!contentRegion) {
        return null;
    }

    const portal = document.createElement('div');
    portal.id = 'ccwp-workspace-portal';
    portal.className = 'ccwp-workspace-portal';
    contentRegion.appendChild(portal);

    return portal;
}

function findOrCreateToolbarSlot(): HTMLElement | null {
    const existing = document.getElementById('ccwp-toolbar-toggle-slot');
    if (existing) {
        return existing;
    }

    const headerSettings =
        document.querySelector('.editor-header__settings') ||
        document.querySelector('.edit-post-header__settings');

    if (!headerSettings) {
        return null;
    }

    const slot = document.createElement('div');
    slot.id = 'ccwp-toolbar-toggle-slot';
    slot.className = 'ccwp-toolbar-toggle-slot';
    headerSettings.insertBefore(slot, headerSettings.firstChild);

    return slot;
}

function formatStoredDateForDisplay(isoValue: unknown): string {
    if (typeof isoValue !== 'string' || !isoValue.trim()) {
        return '';
    }

    return dateToFormat(isoValue, {input: 'yyyy-MM-dd', output: 'MM/dd/yyyy'}) ?? '';
}

const CurtainCallWorkspace: FC = () => {
    const postId = useSelect(select => select(editorStore).getCurrentPostId() as number | null, []);
    const postType = useSelect(select => select(editorStore).getCurrentPostType() as PostType | null, []);
    const postStatus = useSelect(
        select => select(editorStore).getEditedPostAttribute('status') as string | undefined,
        []
    );
    const editedTitle = useSelect(
        select => (select(editorStore).getEditedPostAttribute('title') as string | undefined) ?? '',
        []
    );
    const {editPost} = useDispatch(editorStore);

    const isSupportedPostType = postType === PostType.Production || postType === PostType.CastCrew;
    const isProduction = postType === PostType.Production;
    const isUnsavedPost = !postId || postStatus === 'auto-draft';

    const [isExpanded, setIsExpanded] = useState(true);
    const [activeTab, setActiveTab] = useState<WorkspaceTab>('details');
    const [workspacePortal, setWorkspacePortal] = useState<HTMLElement | null>(() => (
        typeof document !== 'undefined' ? findOrCreateWorkspacePortal() : null
    ));
    const [toolbarSlot, setToolbarSlot] = useState<HTMLElement | null>(() => (
        typeof document !== 'undefined' ? findOrCreateToolbarSlot() : null
    ));
    const [dateDrafts, setDateDrafts] = useState<Record<string, string>>({});

    // Track whether the post title is still eligible for auto-generation
    const autoTitleRef = useRef<{initialized: boolean; enabled: boolean; lastAutoTitle: string}>({
        initialized: false,
        enabled: false,
        lastAutoTitle: '',
    });

    useEffect(() => {
        if (!autoTitleRef.current.initialized && postId) {
            const trimmed = editedTitle.trim();
            const isBlankInitial = trimmed === '' || trimmed === 'Auto Draft';
            autoTitleRef.current = {
                initialized: true,
                enabled: isBlankInitial,
                lastAutoTitle: '',
            };
        } else if (
            autoTitleRef.current.initialized &&
            autoTitleRef.current.enabled &&
            editedTitle !== autoTitleRef.current.lastAutoTitle &&
            editedTitle.trim() !== '' &&
            editedTitle.trim() !== 'Auto Draft'
        ) {
            // User manually customized the post title; stop auto-overwriting it
            autoTitleRef.current.enabled = false;
        }
    }, [postId, editedTitle]);

    // Mount portals once Gutenberg shell nodes appear
    useEffect(() => {
        if (!isSupportedPostType || (workspacePortal && toolbarSlot)) {
            return;
        }

        const observer = new MutationObserver(() => {
            const nextWorkspace = workspacePortal ?? findOrCreateWorkspacePortal();
            const nextToolbar = toolbarSlot ?? findOrCreateToolbarSlot();

            if (nextWorkspace && !workspacePortal) {
                setWorkspacePortal(nextWorkspace);
            }
            if (nextToolbar && !toolbarSlot) {
                setToolbarSlot(nextToolbar);
            }
            if (nextWorkspace && nextToolbar) {
                observer.disconnect();
            }
        });

        observer.observe(document.body, {childList: true, subtree: true});

        return () => {
            observer.disconnect();
        };
    }, [isSupportedPostType, workspacePortal, toolbarSlot]);

    // Entity meta via Gutenberg REST meta
    const [rawMeta, setRawMeta] = useEntityProp(
        'postType',
        isSupportedPostType ? postType : PostType.Production,
        'meta'
    );
    const meta = useMemo<Record<string, string>>(
        () => (rawMeta && typeof rawMeta === 'object' ? (rawMeta as Record<string, string>) : {}),
        [rawMeta]
    );

    // Relations store
    const relations = useSelect(
        select => (select(relationsStore) as RelationsStoreSelectors).getRelations(),
        []
    );
    const isLoadingRelations = useSelect(
        select => (select(relationsStore) as RelationsStoreSelectors).isLoading(),
        []
    );
    const isAttaching = useSelect(
        select => (select(relationsStore) as RelationsStoreSelectors).isAttaching(),
        []
    );
    const pendingKeys = useSelect(
        select => (select(relationsStore) as RelationsStoreSelectors).getPendingKeys(),
        []
    );
    const relationsError = useSelect(
        select => (select(relationsStore) as RelationsStoreSelectors).getError(),
        []
    );
    const {
        fetchCastCrew,
        fetchProductions,
        attach,
        attachCastCrew,
        attachProduction,
        detachCastCrew,
        detachProduction,
    } = useRelationsDispatch();

    useEffect(() => {
        if (!isSupportedPostType || isUnsavedPost || !postId) {
            return;
        }

        if (isProduction) {
            void fetchCastCrew(postId);
        } else {
            void fetchProductions(postId);
        }
    }, [isSupportedPostType, isUnsavedPost, isProduction, postId, fetchCastCrew, fetchProductions]);

    // Combobox options for linking opposite post type
    const targetPostType = isProduction ? PostType.CastCrew : PostType.Production;
    const targetRecords = useSelect(
        (select) => {
            if (!isSupportedPostType) {
                return [];
            }

            return select(coreStore).getEntityRecords('postType', targetPostType, {
                per_page: -1,
                status: 'publish',
                _fields: ['id', 'title', 'meta'],
            }) || [];
        },
        [isSupportedPostType, targetPostType]
    );

    const relationOptions = useMemo<RelationOption[]>(() => {
        if (targetPostType === PostType.CastCrew) {
            return (targetRecords as CastCrewEntity[])
                .map((record) => {
                    const first = record.meta?._ccwp_cast_crew_name_first || '';
                    const last = record.meta?._ccwp_cast_crew_name_last || '';
                    const full = buildCastCrewTitle(first, last);

                    return {
                        label: full || record.title?.rendered || `#${record.id}`,
                        value: String(record.id),
                    };
                })
                .sort((a, b) => a.label.localeCompare(b.label));
        }

        return (targetRecords as ProductionEntity[])
            .map((record) => {
                const name = record.meta?._ccwp_production_name || record.title?.rendered || `#${record.id}`;
                const year = extractDateYear(record.meta?._ccwp_production_date_start);
                const label = year ? `${name} (${year})` : name;

                return {
                    label,
                    value: String(record.id),
                };
            })
            .sort((a, b) => a.label.localeCompare(b.label));
    }, [targetRecords, targetPostType]);

    // Map store records to RelationItem[]
    const relationItems = useMemo<RelationItem[]>(() => {
        if (isProduction) {
            return (relations as CastCrewData[])
                .filter(member => Boolean(member.id))
                .map(member => ({
                    id: Number(member.id),
                    name: member.fullName || `#${String(member.id)}`,
                    type: (member.memberType as MemberType) || MemberType.Cast,
                    role: member.role ?? '',
                    order: member.order ?? 0,
                    thumbnailUrl: member.thumbnailUrl ?? null,
                    editUrl: member.editUrl ?? null,
                }));
        }

        return (relations as ProductionData[])
            .filter(prod => Boolean(prod.id))
            .map((prod) => {
                const year = extractDateYear(prod.startDate);

                return {
                    id: Number(prod.id),
                    name: prod.name || `#${String(prod.id)}`,
                    subtitle: year ?? null,
                    type: (prod.memberType as MemberType) || MemberType.Cast,
                    role: prod.role ?? '',
                    order: prod.order ?? 0,
                    thumbnailUrl: prod.thumbnailUrl ?? null,
                    editUrl: prod.editUrl ?? null,
                };
            });
    }, [isProduction, relations]);

    const maybeAutoUpdateTitle = useCallback((nextTitle: string) => {
        if (!autoTitleRef.current.enabled) {
            return;
        }

        autoTitleRef.current.lastAutoTitle = nextTitle;
        void editPost({title: nextTitle});
    }, [editPost]);

    // Production details values & handler
    const productionValues = useMemo<ProductionDetailsValues>(() => ({
        name: meta._ccwp_production_name ?? '',
        date_start: dateDrafts.date_start ?? formatStoredDateForDisplay(meta._ccwp_production_date_start),
        date_end: dateDrafts.date_end ?? formatStoredDateForDisplay(meta._ccwp_production_date_end),
        show_times: meta._ccwp_production_show_times ?? '',
        ticket_url: meta._ccwp_production_ticket_url ?? '',
        venue: meta._ccwp_production_venue ?? '',
    }), [meta, dateDrafts]);

    const handleProductionDetailsChange = useCallback((
        nextValues: ProductionDetailsValues,
        changedField: keyof ProductionDetailsValues
    ) => {
        if (changedField === 'date_start' || changedField === 'date_end') {
            const rawVal = nextValues[changedField];
            const metaKey = changedField === 'date_start'
                ? '_ccwp_production_date_start'
                : '_ccwp_production_date_end';

            if (rawVal.trim() === '') {
                setDateDrafts((prev) => {
                    const next = {...prev};
                    delete next[changedField];
                    return next;
                });
                setRawMeta({...meta, [metaKey]: ''});
            } else if (isValidFormattedDate(rawVal, 'MM/dd/yyyy')) {
                const iso = dateToFormat(rawVal, {input: 'MM/dd/yyyy', output: 'yyyy-MM-dd'}) ?? '';
                setDateDrafts((prev) => {
                    const next = {...prev};
                    delete next[changedField];
                    return next;
                });
                setRawMeta({...meta, [metaKey]: iso});
            } else {
                setDateDrafts(prev => ({...prev, [changedField]: rawVal}));
            }
        } else {
            const metaKey = `_ccwp_production_${changedField}`;
            setRawMeta({...meta, [metaKey]: nextValues[changedField]});
        }

        if (changedField === 'name' || changedField === 'date_start' || changedField === 'date_end') {
            const nextTitle = buildProductionTitle(
                nextValues.name,
                nextValues.date_start,
                nextValues.date_end
            );
            maybeAutoUpdateTitle(nextTitle);
        }
    }, [meta, setRawMeta, maybeAutoUpdateTitle]);

    // Cast & Crew details values & handler
    const castCrewValues = useMemo<CastCrewDetailsValues>(() => ({
        name_first: meta._ccwp_cast_crew_name_first ?? '',
        name_last: meta._ccwp_cast_crew_name_last ?? '',
        self_title: meta._ccwp_cast_crew_self_title ?? '',
        birthday: dateDrafts.birthday ?? formatStoredDateForDisplay(meta._ccwp_cast_crew_birthday),
        hometown: meta._ccwp_cast_crew_hometown ?? '',
        fun_fact: meta._ccwp_cast_crew_fun_fact ?? '',
        website_link: meta._ccwp_cast_crew_website_link ?? '',
        instagram_link: meta._ccwp_cast_crew_instagram_link ?? '',
        facebook_link: meta._ccwp_cast_crew_facebook_link ?? '',
        twitter_link: meta._ccwp_cast_crew_twitter_link ?? '',
    }), [meta, dateDrafts]);

    const handleCastCrewDetailsChange = useCallback((
        nextValues: CastCrewDetailsValues,
        changedField: keyof CastCrewDetailsValues
    ) => {
        if (changedField === 'birthday') {
            const rawVal = nextValues.birthday;
            if (rawVal.trim() === '') {
                setDateDrafts((prev) => {
                    const next = {...prev};
                    delete next.birthday;
                    return next;
                });
                setRawMeta({...meta, _ccwp_cast_crew_birthday: ''});
            } else if (isValidFormattedDate(rawVal, 'MM/dd/yyyy')) {
                const iso = dateToFormat(rawVal, {input: 'MM/dd/yyyy', output: 'yyyy-MM-dd'}) ?? '';
                setDateDrafts((prev) => {
                    const next = {...prev};
                    delete next.birthday;
                    return next;
                });
                setRawMeta({...meta, _ccwp_cast_crew_birthday: iso});
            } else {
                setDateDrafts(prev => ({...prev, birthday: rawVal}));
            }
        } else {
            const metaKey = `_ccwp_cast_crew_${changedField}`;
            setRawMeta({...meta, [metaKey]: nextValues[changedField]});
        }

        if (changedField === 'name_first' || changedField === 'name_last') {
            const nextTitle = buildCastCrewTitle(nextValues.name_first, nextValues.name_last);
            maybeAutoUpdateTitle(nextTitle);
        }
    }, [meta, setRawMeta, maybeAutoUpdateTitle]);

    // Relations callbacks
    const handleAttachRelation = useCallback(async (payload: RelationAttachPayload) => {
        if (!postId) {
            return;
        }

        if (isProduction) {
            await attachCastCrew({
                productionId: postId,
                castcrewId: payload.id,
                type: payload.type,
                role: payload.role,
                customOrder: payload.order,
                isNew: true,
            });
        } else {
            await attachProduction({
                productionId: payload.id,
                castcrewId: postId,
                type: payload.type,
                role: payload.role,
                customOrder: payload.order,
                isNew: true,
            });
        }
    }, [postId, isProduction, attachCastCrew, attachProduction]);

    const handleUpdateRelation = useCallback(async (payload: RelationUpdatePayload) => {
        if (!postId) {
            return;
        }

        if (isProduction) {
            await attachCastCrew({
                productionId: postId,
                castcrewId: payload.id,
                type: payload.type,
                previousType: payload.previousType,
                role: payload.role,
                customOrder: payload.order,
            });
        } else {
            await attachProduction({
                productionId: payload.id,
                castcrewId: postId,
                type: payload.type,
                previousType: payload.previousType,
                role: payload.role,
                customOrder: payload.order,
            });
        }
    }, [postId, isProduction, attachCastCrew, attachProduction]);

    const handleRemoveRelation = useCallback(async (payload: RelationRemovePayload) => {
        if (!postId) {
            return;
        }

        if (isProduction) {
            await detachCastCrew({
                productionId: postId,
                castcrewId: payload.id,
                type: payload.type,
            });
        } else {
            await detachProduction({
                productionId: payload.id,
                castcrewId: postId,
                type: payload.type,
            });
        }
    }, [postId, isProduction, detachCastCrew, detachProduction]);

    const handleReorderRelations = useCallback(async (payload: RelationReorderPayload) => {
        if (!postId || !isProduction || payload.changedItems.length === 0) {
            return;
        }

        await Promise.all(
            payload.changedItems.map(item => attach({
                productionId: postId,
                castcrewId: item.id,
                type: item.type,
                role: item.role,
                customOrder: item.order,
            }))
        );

        await fetchCastCrew(postId, undefined, {silent: true});
    }, [postId, isProduction, attach, fetchCastCrew]);

    const getRowPendingKey = useCallback((item: RelationItem) => {
        if (!postId) {
            return `${item.id}:${item.type}`;
        }

        return isProduction
            ? getRelationPendingKey(postId, item.id, item.type)
            : getRelationPendingKey(item.id, postId, item.type);
    }, [postId, isProduction]);

    const toggleWorkspace = useCallback(() => {
        setIsExpanded(prev => !prev);
    }, []);

    if (!isSupportedPostType) {
        return null;
    }

    const relationsTabLabel = isProduction
        ? sprintf(
            /* translators: %d: number of linked cast and crew members */
            __('Cast & Crew (%d)', 'curtain-call'),
            relationItems.length
        )
        : sprintf(
            /* translators: %d: number of linked productions */
            __('Productions (%d)', 'curtain-call'),
            relationItems.length
        );

    const workspaceTitle = isProduction
        ? __('Production Workspace', 'curtain-call')
        : __('Cast & Crew Workspace', 'curtain-call');

    const workspaceCard = (
        <section
            className={`ccwp-workspace${isExpanded ? ' is-expanded' : ' is-collapsed'}`}
            aria-label={__('Curtain Call Workspace', 'curtain-call')}
        >
            <header className="ccwp-workspace-header">
                <div className="ccwp-workspace-brand">
                    <span className="ccwp-workspace-icon">
                        <TheatreCurtains size={18} />
                    </span>
                    <span className="ccwp-workspace-title">{workspaceTitle}</span>
                </div>

                <div
                    className="ccwp-workspace-tabs"
                    role="tablist"
                    aria-label={workspaceTitle}
                >
                    <button
                        type="button"
                        role="tab"
                        aria-selected={isExpanded && activeTab === 'details'}
                        className={`ccwp-workspace-tab${isExpanded && activeTab === 'details' ? ' is-active' : ''}`}
                        onClick={() => {
                            setActiveTab('details');
                            setIsExpanded(true);
                        }}
                    >
                        {__('Details', 'curtain-call')}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected={isExpanded && activeTab === 'relations'}
                        className={`ccwp-workspace-tab${isExpanded && activeTab === 'relations' ? ' is-active' : ''}`}
                        onClick={() => {
                            setActiveTab('relations');
                            setIsExpanded(true);
                        }}
                    >
                        {relationsTabLabel}
                    </button>
                </div>

                <Button
                    type="button"
                    size="small"
                    icon={isExpanded ? chevronDown : chevronUp}
                    label={isExpanded
                        ? __('Collapse Curtain Call Workspace', 'curtain-call')
                        : __('Expand Curtain Call Workspace', 'curtain-call')}
                    aria-expanded={isExpanded}
                    className="ccwp-workspace-collapse-btn"
                    onClick={toggleWorkspace}
                />
            </header>

            {isExpanded && (
                <div className="ccwp-workspace-body" role="tabpanel">
                    <div className="ccwp-workspace-body-inner">
                        {activeTab === 'details'
                            ? (
                                isProduction
                                    ? (
                                        <ProductionDetailsForm
                                            values={productionValues}
                                            onChange={handleProductionDetailsChange}
                                            defaultTicketUrl={window.CCWP_SETTINGS?.defaultTicketUrl ?? ''}
                                            renderHiddenInputs={false}
                                        />
                                    )
                                    : (
                                        <CastCrewDetailsForm
                                            values={castCrewValues}
                                            onChange={handleCastCrewDetailsChange}
                                            renderHiddenInputs={false}
                                        />
                                    )
                            )
                            : (
                                <RelationsPanel
                                    mode={isProduction ? 'production' : 'cast_crew'}
                                    persistence="rest"
                                    items={relationItems}
                                    options={relationOptions}
                                    isLoading={isLoadingRelations}
                                    isAttaching={isAttaching}
                                    isUnsavedPost={isUnsavedPost}
                                    error={relationsError}
                                    pendingKeys={pendingKeys}
                                    getRowPendingKey={getRowPendingKey}
                                    onAttach={handleAttachRelation}
                                    onUpdate={handleUpdateRelation}
                                    onRemove={handleRemoveRelation}
                                    onReorder={isProduction ? handleReorderRelations : undefined}
                                />
                            )}
                    </div>
                </div>
            )}
        </section>
    );

    const toolbarToggle = (
        <Button
            type="button"
            icon={<TheatreCurtains size={20} />}
            label={__('Toggle Curtain Call Workspace', 'curtain-call')}
            isPressed={isExpanded}
            className="ccwp-toolbar-toggle-button"
            onClick={toggleWorkspace}
        />
    );

    return (
        <>
            <PluginMoreMenuItem
                icon={<TheatreCurtains size={18} />}
                onClick={toggleWorkspace}
            >
                {isExpanded
                    ? __('Hide Curtain Call Workspace', 'curtain-call')
                    : __('Show Curtain Call Workspace', 'curtain-call')}
            </PluginMoreMenuItem>

            {toolbarSlot && createPortal(toolbarToggle, toolbarSlot)}
            {workspacePortal && createPortal(workspaceCard, workspacePortal)}
        </>
    );
};

CurtainCallWorkspace.displayName = 'CurtainCallWorkspace';

export default CurtainCallWorkspace;
