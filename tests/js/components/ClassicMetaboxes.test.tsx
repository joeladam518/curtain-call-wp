import {fireEvent, render, screen} from '@testing-library/react';
import ProductionDetailsMetabox from '@js/components/ProductionDetailsMetabox';
import CastCrewDetailsMetabox from '@js/components/CastCrewDetailsMetabox';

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
        TextControl: ({label, value, onChange, name, type = 'text', required, help}: any) => {
            const id = name || 'ccwp-text-input';
            return (
                <div>
                    <label htmlFor={id}>{label}</label>
                    <input
                        id={id}
                        type={type}
                        name={name}
                        value={value}
                        required={required}
                        onChange={e => onChange(e.target.value)}
                    />
                    {help && <p>{help}</p>}
                </div>
            );
        },
    };
});

describe('Classic Editor metabox auto-title sync', () => {
    beforeEach(() => {
        document.body.innerHTML = '<label id="title-prompt-text"></label><input id="title" value="" />';
    });

    it('auto-fills #title on ProductionDetailsMetabox without stale closures', () => {
        render(<ProductionDetailsMetabox />);

        const titleInput = document.getElementById('title') as HTMLInputElement;
        fireEvent.change(screen.getByLabelText(/Production Name/), {target: {value: 'Hamlet'}});
        expect(titleInput.value).toBe('Hamlet');

        fireEvent.change(screen.getByLabelText(/Opening Date/), {target: {value: '10/15/2026'}});
        expect(titleInput.value).toBe('Hamlet - 2026');
    });

    it('does not overwrite an existing Classic #title on CastCrewDetailsMetabox', () => {
        const titleInput = document.getElementById('title') as HTMLInputElement;
        titleInput.value = 'Custom Stage Name';

        render(<CastCrewDetailsMetabox />);

        fireEvent.change(screen.getByLabelText(/First Name/), {target: {value: 'Jane'}});
        fireEvent.change(screen.getByLabelText(/Last Name/), {target: {value: 'Doe'}});

        expect(titleInput.value).toBe('Custom Stage Name');
    });

    it('auto-fills blank #title on CastCrewDetailsMetabox as first and last names are entered', () => {
        render(<CastCrewDetailsMetabox />);

        const titleInput = document.getElementById('title') as HTMLInputElement;
        fireEvent.change(screen.getByLabelText(/First Name/), {target: {value: 'Jane'}});
        expect(titleInput.value).toBe('Jane');

        fireEvent.change(screen.getByLabelText(/Last Name/), {target: {value: 'Doe'}});
        expect(titleInput.value).toBe('Jane Doe');
    });
});
