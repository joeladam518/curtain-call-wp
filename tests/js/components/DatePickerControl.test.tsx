import {useState} from 'react';
import {fireEvent, render, screen} from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import DatePickerControl from '@js/components/DatePickerControl';

jest.mock('@wordpress/components', () => {
    return {
        BaseControl: ({label, id, help, children}: any) => (
            <div>
                <label htmlFor={id}>{label}</label>
                {children}
                {help && <p>{help}</p>}
            </div>
        ),
        Button: ({label, onClick, className, 'aria-expanded': ariaExpanded, disabled}: any) => (
            <button
                type="button"
                aria-label={label}
                aria-expanded={ariaExpanded}
                className={className}
                disabled={disabled}
                onClick={onClick}
            >
                {label}
            </button>
        ),
        Popover: ({children}: any) => (
            <div data-testid="date-popover">{children}</div>
        ),
        DatePicker: ({onChange}: any) => (
            <div data-testid="wp-date-picker">
                <button type="button" onClick={() => onChange('2026-07-04T00:00:00')}>
                    Pick July 4 2026
                </button>
            </div>
        ),
    };
});

function ControlledDatePicker({initialValue = '', name = 'ccwp_date_start'}: {initialValue?: string; name?: string}) {
    const [val, setVal] = useState(initialValue);

    return (
        <div>
            <DatePickerControl
                label="Opening Date"
                name={name}
                value={val}
                onChange={setVal}
                required
            />
            <button type="button">Outside Element</button>
        </div>
    );
}

describe('DatePickerControl', () => {
    it('opens on focus/toggle click and closes on outside click or Escape', async () => {
        const user = userEvent.setup();
        render(<ControlledDatePicker />);

        expect(screen.queryByTestId('date-popover')).not.toBeInTheDocument();

        const input = screen.getByLabelText(/Opening Date/);
        await user.click(input);
        expect(screen.getByTestId('date-popover')).toBeInTheDocument();

        await user.keyboard('{Escape}');
        expect(screen.queryByTestId('date-popover')).not.toBeInTheDocument();

        await user.click(screen.getByRole('button', {name: 'Toggle calendar'}));
        expect(screen.getByTestId('date-popover')).toBeInTheDocument();

        fireEvent.mouseDown(screen.getByRole('button', {name: 'Outside Element'}));
        expect(screen.queryByTestId('date-popover')).not.toBeInTheDocument();
    });

    it('auto-closes on selecting a date and updates hidden ISO input', async () => {
        const user = userEvent.setup();
        const {container} = render(<ControlledDatePicker />);

        await user.click(screen.getByRole('button', {name: 'Toggle calendar'}));
        await user.click(screen.getByRole('button', {name: 'Pick July 4 2026'}));

        expect(screen.queryByTestId('date-popover')).not.toBeInTheDocument();
        expect(screen.getByLabelText(/Opening Date/)).toHaveValue('07/04/2026');

        const hidden = container.querySelector('input[type="hidden"][name="ccwp_date_start"]');
        expect(hidden).toHaveValue('2026-07-04');
    });

    it('clears both display and hidden values when clear button is clicked', async () => {
        const user = userEvent.setup();
        const {container} = render(<ControlledDatePicker initialValue="05/14/2026" />);

        const hidden = container.querySelector('input[type="hidden"][name="ccwp_date_start"]');
        expect(hidden).toHaveValue('2026-05-14');

        await user.click(screen.getByRole('button', {name: 'Clear date'}));
        expect(screen.getByLabelText(/Opening Date/)).toHaveValue('');
        expect(hidden).toHaveValue('');
    });

    it('shows validation hint on invalid typed date without wiping previously saved hidden value', () => {
        const {container} = render(<ControlledDatePicker initialValue="05/14/2026" />);

        const input = screen.getByLabelText(/Opening Date/);
        const hidden = container.querySelector('input[type="hidden"][name="ccwp_date_start"]');
        expect(hidden).toHaveValue('2026-05-14');

        fireEvent.change(input, {target: {value: '99/99/2026'}});

        expect(screen.getByRole('alert')).toHaveTextContent(/valid date/i);
        expect(hidden).toHaveValue('2026-05-14');
    });
});
