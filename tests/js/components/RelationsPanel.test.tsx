import {fireEvent, render, screen, within} from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import RelationsPanel from '@js/components/RelationsPanel';
import {type RelationItem} from '@js/components/RelationsPanel/types';
import MemberType from '@js/enums/MemberType';

jest.mock('@wordpress/components', () => {
    return {
        Button: ({children, label, onClick, disabled}: any) => (
            <button
                type="button"
                aria-label={label}
                disabled={disabled}
                onClick={onClick}
            >
                {children || label}
            </button>
        ),
        ComboboxControl: ({label, value, options, onChange}: any) => (
            <div>
                <label htmlFor="ccwp-combobox">{label}</label>
                <select
                    id="ccwp-combobox"
                    value={value}
                    onChange={e => onChange(e.target.value)}
                >
                    <option value="">Select...</option>
                    {options.map((opt: {label: string; value: string}) => (
                        <option key={opt.value} value={opt.value}>{opt.label}</option>
                    ))}
                </select>
            </div>
        ),
        Notice: ({children, status}: any) => (
            <div role="status" data-status={status}>{children}</div>
        ),
        SelectControl: ({label, value, options, onChange, disabled}: any) => (
            <select
                aria-label={label}
                value={value}
                disabled={disabled}
                onChange={e => onChange(e.target.value)}
            >
                {options.map((opt: {label: string; value: string}) => (
                    <option key={opt.value} value={opt.value}>{opt.label}</option>
                ))}
            </select>
        ),
        Spinner: () => <span role="progressbar">Loading</span>,
        TextControl: ({label, value, onChange, type = 'text', disabled, placeholder}: any) => (
            <input
                aria-label={label}
                type={type}
                value={value}
                placeholder={placeholder}
                disabled={disabled}
                onChange={e => onChange(e.target.value)}
            />
        ),
    };
});

const OPTIONS = [
    {label: 'Jane Doe', value: '101'},
    {label: 'John Smith', value: '102'},
];

const INITIAL_ITEMS: RelationItem[] = [
    {
        id: 101,
        name: 'Jane Doe',
        type: MemberType.Cast,
        role: 'Hamlet',
        order: 0,
        thumbnailUrl: 'http://wpsite.test/jane.jpg',
        editUrl: 'http://wpsite.test/wp-admin/post.php?post=101&action=edit',
    },
    {
        id: 102,
        name: 'John Smith',
        type: MemberType.Cast,
        role: 'Horatio',
        order: 1,
    },
];

describe('RelationsPanel', () => {
    it('keeps Save disabled on untouched rows even when order is 0 or blank, and enables when modified', async () => {
        const user = userEvent.setup();
        const onUpdate = jest.fn().mockResolvedValue(undefined);

        render(
            <RelationsPanel
                mode="production"
                persistence="rest"
                items={INITIAL_ITEMS}
                options={OPTIONS}
                onAttach={jest.fn()}
                onUpdate={onUpdate}
                onRemove={jest.fn()}
            />
        );

        const rows = screen.getAllByRole('row');
        // Row 1 is Jane Doe (header is row 0)
        const janeRow = rows[1];
        const saveButton = within(janeRow).getByRole('button', {name: 'Save'});
        expect(saveButton).toBeDisabled();

        // Clearing order to '' when saved order is 0 should NOT make the row dirty
        const orderInput = within(janeRow).getByLabelText('Order');
        fireEvent.change(orderInput, {target: {value: ''}});
        expect(saveButton).toBeDisabled();

        // Changing role enables Save and submits normalized order
        const roleInput = within(janeRow).getByLabelText('Role');
        await user.clear(roleInput);
        await user.type(roleInput, 'Ophelia');
        expect(saveButton).toBeEnabled();

        await user.click(saveButton);
        expect(onUpdate).toHaveBeenCalledWith({
            id: 101,
            type: MemberType.Cast,
            previousType: undefined,
            role: 'Ophelia',
            order: 0,
        });
    });

    it('prevents duplicate (id, type) while allowing same person as Cast and Crew', async () => {
        const user = userEvent.setup();
        const onAttach = jest.fn().mockResolvedValue(undefined);

        render(
            <RelationsPanel
                mode="production"
                persistence="rest"
                items={INITIAL_ITEMS}
                options={OPTIONS}
                onAttach={onAttach}
                onUpdate={jest.fn()}
                onRemove={jest.fn()}
            />
        );

        // Try adding Jane Doe again as Cast -> blocked
        await user.selectOptions(screen.getByLabelText('Cast or Crew Member'), '101');
        await user.click(screen.getByRole('button', {name: 'Attach'}));

        expect(screen.getByRole('alert')).toHaveTextContent(/already listed under Cast/i);
        expect(onAttach).not.toHaveBeenCalled();

        // Switch Add bar type to Crew -> allowed!
        const addBar = screen.getByLabelText('Cast or Crew Member').closest('.ccwp-relations-add-bar') as HTMLElement;
        await user.selectOptions(within(addBar).getByLabelText('Type'), MemberType.Crew);
        await user.type(within(addBar).getByLabelText('Role'), 'Director');
        await user.click(screen.getByRole('button', {name: 'Attach'}));

        expect(onAttach).toHaveBeenCalledWith({
            id: 101,
            type: MemberType.Crew,
            role: 'Director',
            order: 1,
        });
    });

    it('passes previousType when switching Cast to Crew', async () => {
        const user = userEvent.setup();
        const onUpdate = jest.fn().mockResolvedValue(undefined);

        render(
            <RelationsPanel
                mode="production"
                persistence="rest"
                items={[INITIAL_ITEMS[0]]}
                options={OPTIONS}
                onAttach={jest.fn()}
                onUpdate={onUpdate}
                onRemove={jest.fn()}
            />
        );

        const row = screen.getAllByRole('row')[1];
        await user.selectOptions(within(row).getByLabelText('Type'), MemberType.Crew);
        await user.click(within(row).getByRole('button', {name: 'Save'}));

        expect(onUpdate).toHaveBeenCalledWith({
            id: 101,
            type: MemberType.Crew,
            previousType: MemberType.Cast,
            role: 'Hamlet',
            order: 0,
        });
    });

    it('supports Up/Down reordering on production cast/crew sections', async () => {
        const user = userEvent.setup();
        const onReorder = jest.fn().mockResolvedValue(undefined);

        render(
            <RelationsPanel
                mode="production"
                persistence="rest"
                items={INITIAL_ITEMS}
                options={OPTIONS}
                onAttach={jest.fn()}
                onUpdate={jest.fn()}
                onRemove={jest.fn()}
                onReorder={onReorder}
            />
        );

        const secondRow = screen.getAllByRole('row')[2];
        await user.click(within(secondRow).getByRole('button', {name: 'Move up'}));

        expect(onReorder).toHaveBeenCalledWith({
            type: MemberType.Cast,
            orderedItems: [
                expect.objectContaining({id: 102, order: 1}),
                expect.objectContaining({id: 101, order: 2}),
            ],
            changedItems: [
                expect.objectContaining({id: 101, order: 2}),
            ],
        });
    });

    it('renders hidden form inputs in Classic form mode and shows per-row pending state without unmounting', () => {
        const {container} = render(
            <RelationsPanel
                mode="production"
                persistence="form"
                items={INITIAL_ITEMS}
                options={OPTIONS}
                pendingKeys={{'101:cast': true}}
                onAttach={jest.fn()}
                onUpdate={jest.fn()}
                onRemove={jest.fn()}
            />
        );

        expect(container.querySelector('input[name="ccwp_add_cast_to_production[0][cast_and_crew_id]"]'))
            .toHaveValue('101');
        expect(container.querySelector('input[name="ccwp_add_cast_to_production[0][role]"]'))
            .toHaveValue('Hamlet');

        // Row 1 is pending, Row 2 stays interactive
        const rows = screen.getAllByRole('row');
        expect(within(rows[1]).getByRole('progressbar')).toBeInTheDocument();
        expect(within(rows[2]).getByLabelText('Role')).not.toBeDisabled();
    });
});
