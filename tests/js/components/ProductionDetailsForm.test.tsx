import {useState} from 'react';
import {fireEvent, render, screen} from '@testing-library/react';
import ProductionDetailsForm, {type ProductionDetailsValues} from '@js/components/ProductionDetailsForm';

jest.mock('@wordpress/components', () => {
    return {
        BaseControl: ({label, id, help, children}: any) => (
            <div>
                <label htmlFor={id}>{label}</label>
                {children}
                {help && <p>{help}</p>}
            </div>
        ),
        Button: ({label, onClick, disabled}: any) => (
            <button
                type="button"
                aria-label={label}
                disabled={disabled}
                onClick={onClick}
            >
                {label}
            </button>
        ),
        Popover: ({children}: any) => <div>{children}</div>,
        DatePicker: () => <div />,
        TextControl: ({label, value, onChange, name, type = 'text', placeholder, required, help}: any) => {
            const id = name || 'ccwp-text-input';
            return (
                <div>
                    <label htmlFor={id}>{label}</label>
                    <input
                        id={id}
                        type={type}
                        name={name}
                        value={value}
                        placeholder={placeholder}
                        required={required}
                        onChange={e => onChange(e.target.value)}
                    />
                    {help && <p>{help}</p>}
                </div>
            );
        },
    };
});

function Wrapper({
    initial,
    defaultTicketUrl = '',
    renderHiddenInputs = true,
}: {
    initial?: Partial<ProductionDetailsValues>;
    defaultTicketUrl?: string;
    renderHiddenInputs?: boolean;
}) {
    const [values, setValues] = useState<ProductionDetailsValues>({
        name: '',
        date_start: '',
        date_end: '',
        show_times: '',
        ticket_url: '',
        venue: '',
        ...initial,
    });

    return (
        <ProductionDetailsForm
            values={values}
            onChange={setValues}
            defaultTicketUrl={defaultTicketUrl}
            renderHiddenInputs={renderHiddenInputs}
        />
    );
}

describe('ProductionDetailsForm', () => {
    it('renders required fields, default ticket URL placeholder, and Classic hidden date inputs', () => {
        const {container} = render(
            <Wrapper
                initial={{name: 'Macbeth', date_start: '10/01/2026', date_end: '10/25/2026'}}
                defaultTicketUrl="https://tickets.hattrick.org"
            />
        );

        expect(screen.getByLabelText(/Production Name/)).toHaveValue('Macbeth');
        expect(screen.getByLabelText(/Ticket URL/)).toHaveAttribute('placeholder', 'https://tickets.hattrick.org');
        expect(container.querySelector('input[type="hidden"][name="ccwp_date_start"]')).toHaveValue('2026-10-01');
        expect(container.querySelector('input[type="hidden"][name="ccwp_date_end"]')).toHaveValue('2026-10-25');
    });

    it('shows validation alert when closing date is earlier than opening date', () => {
        render(
            <Wrapper
                initial={{name: 'Macbeth', date_start: '10/15/2026', date_end: '10/20/2026'}}
            />
        );

        expect(screen.queryByRole('alert')).not.toBeInTheDocument();

        const closingInput = screen.getByLabelText(/Closing Date/);
        fireEvent.change(closingInput, {target: {value: '10/10/2026'}});

        expect(screen.getByRole('alert')).toHaveTextContent(/on or after the opening date/i);
    });

    it('omits form input names when renderHiddenInputs is false (Gutenberg mode)', () => {
        const {container} = render(
            <Wrapper
                initial={{name: 'Macbeth', date_start: '10/01/2026'}}
                renderHiddenInputs={false}
            />
        );

        expect(container.querySelector('input[name="ccwp_production_name"]')).not.toBeInTheDocument();
        expect(container.querySelector('input[type="hidden"][name="ccwp_date_start"]')).not.toBeInTheDocument();
    });
});
