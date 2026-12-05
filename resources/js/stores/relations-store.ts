import {createReduxStore, useDispatch as useWpDispatch} from '@wordpress/data';
import apiFetch from '@wordpress/api-fetch';
import CastCrewData from '../data/CastCrewData';
import ProductionData from '../data/ProductionData';
import MemberType from '../enums/MemberType';

export type AttachData = {
    productionId: string | number;
    castcrewId: string | number;
    type: MemberType;
    previousType?: MemberType;
    role?: string;
    customOrder?: number;
    isNew?: boolean;
};

export type DetachData = {
    productionId: string | number;
    castcrewId: string | number;
    type?: MemberType;
};

export type FetchOptions = {
    silent?: boolean;
};

export type RelationsState = {
    relations: (CastCrewData[] | ProductionData[]);
    loading: boolean;
    hasLoaded: boolean;
    attaching: boolean;
    pendingKeys: Record<string, boolean>;
    error: string | null;
};

export const DEFAULT_STATE: RelationsState = {
    relations: [],
    loading: false,
    hasLoaded: false,
    attaching: false,
    pendingKeys: {},
    error: null,
};

export function getRelationPendingKey(
    productionId: string | number,
    castcrewId: string | number,
    type?: string | null
): string {
    return `${String(productionId)}:${String(castcrewId)}:${type ?? 'any'}`;
}

// Actions
export const actions = {
    setRelations(relations: (CastCrewData[] | ProductionData[])) {
        return {
            type: 'SET_RELATIONS' as const,
            payload: relations,
        };
    },

    setLoading(loading: boolean) {
        return {
            type: 'SET_LOADING' as const,
            payload: loading,
        };
    },

    setHasLoaded(hasLoaded: boolean) {
        return {
            type: 'SET_HAS_LOADED' as const,
            payload: hasLoaded,
        };
    },

    setAttaching(attaching: boolean) {
        return {
            type: 'SET_ATTACHING' as const,
            payload: attaching,
        };
    },

    setRowPending(key: string, pending: boolean) {
        return {
            type: 'SET_ROW_PENDING' as const,
            payload: {key, pending},
        };
    },

    setError(error: string | null) {
        return {
            type: 'SET_ERROR' as const,
            payload: error,
        };
    },

    fetchCastCrew: (
        productionId: string | number,
        type?: MemberType,
        options?: FetchOptions
    ) => async ({dispatch}: {dispatch: any}) => {
        const silent = options?.silent ?? false;

        if (!silent) {
            dispatch(actions.setLoading(true));
        }
        dispatch(actions.setError(null));

        if (!productionId) {
            if (!silent) {
                dispatch(actions.setLoading(false));
            }
            return;
        }

        const query: Record<string, string> = {production_id: productionId.toString()};

        if (type) {
            query.type = type;
        }

        try {
            const value: unknown = await apiFetch({
                path: '/ccwp/v1/relations/cast-crew?' + new URLSearchParams(query).toString(),
                headers: {'X-WP-Nonce': window.CCWP_SETTINGS?.nonce ?? ''},
            });
            const records = (value || []) as Record<string, unknown>[];
            const castcrew = records.map(record => CastCrewData.fromRecord(record));
            dispatch(actions.setRelations(castcrew));
            dispatch(actions.setHasLoaded(true));
        } catch (e: unknown) {
            const message = e instanceof Error ? e.message : 'Failed to load cast and crew';
            dispatch(actions.setError(message));
            throw e;
        } finally {
            if (!silent) {
                dispatch(actions.setLoading(false));
            }
        }
    },

    fetchProductions: (
        castcrewId: string | number,
        options?: FetchOptions
    ) => async ({dispatch}: {dispatch: any}) => {
        const silent = options?.silent ?? false;

        if (!silent) {
            dispatch(actions.setLoading(true));
        }
        dispatch(actions.setError(null));

        if (!castcrewId) {
            if (!silent) {
                dispatch(actions.setLoading(false));
            }
            return;
        }

        const query: Record<string, string> = {cast_and_crew_id: castcrewId.toString()};

        try {
            const value: unknown = await apiFetch({
                path: '/ccwp/v1/relations/productions?' + new URLSearchParams(query).toString(),
                headers: {'X-WP-Nonce': window.CCWP_SETTINGS?.nonce ?? ''},
            });
            const records = (value || []) as Record<string, unknown>[];
            const productions = records.map(record => ProductionData.fromRecord(record));
            dispatch(actions.setRelations(productions));
            dispatch(actions.setHasLoaded(true));
        } catch (e: unknown) {
            const message = e instanceof Error ? e.message : 'Failed to load productions';
            dispatch(actions.setError(message));
            throw e;
        } finally {
            if (!silent) {
                dispatch(actions.setLoading(false));
            }
        }
    },

    attach: (props: AttachData) => async ({dispatch}: {dispatch: any}) => {
        const rowKey = getRelationPendingKey(
            props.productionId,
            props.castcrewId,
            props.previousType ?? props.type
        );

        if (props.isNew) {
            dispatch(actions.setAttaching(true));
        } else {
            dispatch(actions.setRowPending(rowKey, true));
        }
        dispatch(actions.setError(null));

        const payload: Record<string, unknown> = {
            production_id: props.productionId,
            cast_and_crew_id: props.castcrewId,
            type: props.type,
            role: props.role ?? '',
            custom_order: props.customOrder ?? 0,
        };

        if (props.previousType && props.previousType !== props.type) {
            payload.previous_type = props.previousType;
        }

        try {
            await apiFetch({
                path: '/ccwp/v1/relations',
                method: 'POST',
                data: payload,
                headers: {'X-WP-Nonce': window.CCWP_SETTINGS?.nonce ?? ''},
            });
        } catch (e: unknown) {
            const message = e instanceof Error ? e.message : 'Failed to save relationship';
            dispatch(actions.setError(message));
            throw e;
        } finally {
            if (props.isNew) {
                dispatch(actions.setAttaching(false));
            } else {
                dispatch(actions.setRowPending(rowKey, false));
            }
        }
    },

    attachCastCrew: (props: AttachData) => async ({dispatch}: {dispatch: any}) => {
        await dispatch(actions.attach(props));
        await dispatch(actions.fetchCastCrew(props.productionId, undefined, {silent: true}));
    },

    attachProduction: (props: AttachData) => async ({dispatch}: {dispatch: any}) => {
        await dispatch(actions.attach(props));
        await dispatch(actions.fetchProductions(props.castcrewId, {silent: true}));
    },

    detach: (props: DetachData) => async ({dispatch}: {dispatch: any}) => {
        const rowKey = getRelationPendingKey(props.productionId, props.castcrewId, props.type);
        dispatch(actions.setRowPending(rowKey, true));
        dispatch(actions.setError(null));

        const query: Record<string, string> = {
            production_id: props.productionId.toString(),
            cast_and_crew_id: props.castcrewId.toString(),
        };

        if (props.type) {
            query.type = props.type;
        }

        try {
            await apiFetch({
                path: `/ccwp/v1/relations?${new URLSearchParams(query).toString()}`,
                method: 'DELETE',
                headers: {'X-WP-Nonce': window.CCWP_SETTINGS?.nonce ?? ''},
            });
        } catch (e: unknown) {
            const message = e instanceof Error ? e.message : 'Failed to remove relationship';
            dispatch(actions.setError(message));
            throw e;
        } finally {
            dispatch(actions.setRowPending(rowKey, false));
        }
    },

    detachCastCrew: (props: DetachData) => async ({dispatch, select}: {dispatch: any; select: any}) => {
        await dispatch(actions.detach(props));
        const relations = select.getRelations() as CastCrewData[];
        const targetId = String(props.castcrewId);
        const filteredRelations = props.type
            ? relations.filter(relation => !(String(relation.id) === targetId && relation.memberType === props.type))
            : relations.filter(relation => String(relation.id) !== targetId);
        dispatch(actions.setRelations(filteredRelations));
    },

    detachProduction: (props: DetachData) => async ({dispatch, select}: {dispatch: any; select: any}) => {
        await dispatch(actions.detach(props));
        const relations = select.getRelations() as ProductionData[];
        const targetId = String(props.productionId);
        const filteredRelations = props.type
            ? relations.filter(relation => !(String(relation.id) === targetId && relation.memberType === props.type))
            : relations.filter(relation => String(relation.id) !== targetId);
        dispatch(actions.setRelations(filteredRelations));
    },
};

export type Action =
    ReturnType<typeof actions.setRelations> |
    ReturnType<typeof actions.setLoading> |
    ReturnType<typeof actions.setHasLoaded> |
    ReturnType<typeof actions.setAttaching> |
    ReturnType<typeof actions.setRowPending> |
    ReturnType<typeof actions.setError>;

export const selectors = {
    getRelations(state: RelationsState): (CastCrewData[] | ProductionData[]) {
        return state.relations || [];
    },
    isLoading(state: RelationsState): boolean {
        return state.loading;
    },
    hasLoaded(state: RelationsState): boolean {
        return state.hasLoaded;
    },
    isAttaching(state: RelationsState): boolean {
        return state.attaching;
    },
    getPendingKeys(state: RelationsState): Record<string, boolean> {
        return state.pendingKeys;
    },
    isRowPending(state: RelationsState, key: string): boolean {
        return Boolean(state.pendingKeys[key]);
    },
    getError(state: RelationsState): string | null {
        return state.error;
    },
};

// Reducer
export function reducer(state: RelationsState = DEFAULT_STATE, action: Action): RelationsState {
    switch (action.type) {
        case 'SET_RELATIONS': {
            return {
                ...state,
                relations: action.payload,
            };
        }
        case 'SET_LOADING': {
            return {
                ...state,
                loading: action.payload,
            };
        }
        case 'SET_HAS_LOADED': {
            return {
                ...state,
                hasLoaded: action.payload,
            };
        }
        case 'SET_ATTACHING': {
            return {
                ...state,
                attaching: action.payload,
            };
        }
        case 'SET_ROW_PENDING': {
            const nextPending = {...state.pendingKeys};
            if (action.payload.pending) {
                nextPending[action.payload.key] = true;
            } else {
                delete nextPending[action.payload.key];
            }

            return {
                ...state,
                pendingKeys: nextPending,
            };
        }
        case 'SET_ERROR': {
            return {
                ...state,
                error: action.payload,
            };
        }
        default:
            return state;
    }
}

// Type definitions for use in components
export type RelationsStoreActions = {
    setRelations: (relations: (CastCrewData[] | ProductionData[])) => void;
    setLoading: (isLoading: boolean) => void;
    setHasLoaded: (hasLoaded: boolean) => void;
    setAttaching: (isAttaching: boolean) => void;
    setRowPending: (key: string, pending: boolean) => void;
    setError: (error: string | null) => void;
    fetchCastCrew: (productionId: string | number, type?: MemberType, options?: FetchOptions) => Promise<void>;
    fetchProductions: (castcrewId: string | number, options?: FetchOptions) => Promise<void>;
    attach: (props: AttachData) => Promise<void>;
    attachCastCrew: (props: AttachData) => Promise<void>;
    attachProduction: (props: AttachData) => Promise<void>;
    detach: (props: DetachData) => Promise<void>;
    detachCastCrew: (props: DetachData) => Promise<void>;
    detachProduction: (props: DetachData) => Promise<void>;
};

export type RelationsStoreSelectors = {
    getRelations: () => (CastCrewData[] | ProductionData[]);
    isLoading: () => boolean;
    hasLoaded: () => boolean;
    isAttaching: () => boolean;
    getPendingKeys: () => Record<string, boolean>;
    isRowPending: (key: string) => boolean;
    getError: () => string | null;
};

// Create and register the store
export const STORE_NAME = 'ccwp/relations';

const relationsStore = createReduxStore(STORE_NAME, {
    reducer,
    actions,
    selectors,
});

export const useDispatch = () => useWpDispatch(relationsStore) as RelationsStoreActions;

declare module '@wordpress/data' {
    function dispatch(key: 'ccwp/relations'): RelationsStoreActions;
    function select(key: 'ccwp/relations'): RelationsStoreSelectors;
}

export default relationsStore;
