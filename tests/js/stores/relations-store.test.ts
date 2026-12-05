import apiFetch from '@wordpress/api-fetch';
import MemberType from '@js/enums/MemberType';
import CastCrewData from '@js/data/CastCrewData';
import {
    actions,
    DEFAULT_STATE,
    getRelationPendingKey,
    reducer,
    selectors,
} from '@js/stores/relations-store';

jest.mock('@wordpress/api-fetch', () => jest.fn());
jest.mock('@wordpress/data', () => ({
    createReduxStore: jest.fn((name, config) => ({name, config})),
    useDispatch: jest.fn(),
}));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

describe('relations-store', () => {
    beforeEach(() => {
        mockedApiFetch.mockReset();
        window.CCWP_SETTINGS = {nonce: 'test-nonce'};
    });

    it('tracks per-row pending keys without touching global loading state', () => {
        const key = getRelationPendingKey(10, 42, MemberType.Cast);
        let state = reducer(DEFAULT_STATE, actions.setRowPending(key, true));

        expect(selectors.isLoading(state)).toBe(false);
        expect(selectors.isRowPending(state, key)).toBe(true);

        state = reducer(state, actions.setRowPending(key, false));
        expect(selectors.isRowPending(state, key)).toBe(false);
    });

    it('sends previous_type when switching types in attach action and uses per-row pending state', async () => {
        mockedApiFetch.mockResolvedValueOnce({ok: true});

        const dispatched: unknown[] = [];
        const dispatch = (action: unknown) => {
            dispatched.push(action);
        };

        await actions.attach({
            productionId: 10,
            castcrewId: 42,
            type: MemberType.Crew,
            previousType: MemberType.Cast,
            role: 'Director',
            customOrder: 1,
        })({dispatch});

        expect(mockedApiFetch).toHaveBeenCalledWith({
            path: '/ccwp/v1/relations',
            method: 'POST',
            data: {
                production_id: 10,
                cast_and_crew_id: 42,
                type: MemberType.Crew,
                previous_type: MemberType.Cast,
                role: 'Director',
                custom_order: 1,
            },
            headers: {'X-WP-Nonce': 'test-nonce'},
        });

        const key = getRelationPendingKey(10, 42, MemberType.Cast);
        expect(dispatched).toContainEqual(actions.setRowPending(key, true));
        expect(dispatched).toContainEqual(actions.setRowPending(key, false));
        expect(dispatched).not.toContainEqual(actions.setLoading(true));
    });

    it('refreshes cast/crew silently after attachCastCrew without wiping loaded relations', async () => {
        mockedApiFetch
            .mockResolvedValueOnce({ok: true})
            .mockResolvedValueOnce([
                {
                    ID: 42,
                    nameFirst: 'Jane',
                    nameLast: 'Doe',
                    fullName: 'Jane Doe',
                    type: 'cast',
                    role: 'Hamlet',
                    order: 1,
                    thumbnailUrl: 'http://wpsite.test/jane.jpg',
                    editUrl: 'http://wpsite.test/wp-admin/post.php?post=42&action=edit',
                },
            ]);

        const dispatched: unknown[] = [];
        const dispatch = async (action: any) => {
            if (typeof action === 'function') {
                return action({dispatch});
            }
            dispatched.push(action);
        };

        await actions.attachCastCrew({
            productionId: 10,
            castcrewId: 42,
            type: MemberType.Cast,
            role: 'Hamlet',
            customOrder: 1,
        })({dispatch});

        expect(dispatched).not.toContainEqual(actions.setLoading(true));
        const setRelationsAction = dispatched.find(
            (item: any) => item?.type === 'SET_RELATIONS'
        ) as {payload: CastCrewData[]} | undefined;
        expect(setRelationsAction?.payload).toHaveLength(1);
        expect(setRelationsAction?.payload[0].thumbnailUrl).toBe('http://wpsite.test/jane.jpg');
        expect(setRelationsAction?.payload[0].editUrl).toBe('http://wpsite.test/wp-admin/post.php?post=42&action=edit');
    });

    it('detaches only the matching (id, type) entry from loaded relations', async () => {
        mockedApiFetch.mockResolvedValueOnce({ok: true});

        const existing = [
            new CastCrewData({id: 42, fullName: 'Jane Doe', memberType: MemberType.Cast, role: 'Hamlet'}),
            new CastCrewData({id: 42, fullName: 'Jane Doe', memberType: MemberType.Crew, role: 'Director'}),
        ];

        const dispatched: unknown[] = [];
        const dispatch = async (action: any) => {
            if (typeof action === 'function') {
                return action({dispatch});
            }
            dispatched.push(action);
        };

        await actions.detachCastCrew({
            productionId: 10,
            castcrewId: 42,
            type: MemberType.Cast,
        })({
            dispatch,
            select: {getRelations: () => existing},
        });

        const setRelationsAction = dispatched.find(
            (item: any) => item?.type === 'SET_RELATIONS'
        ) as {payload: CastCrewData[]} | undefined;
        expect(setRelationsAction?.payload).toHaveLength(1);
        expect(setRelationsAction?.payload[0].memberType).toBe(MemberType.Crew);
    });
});
