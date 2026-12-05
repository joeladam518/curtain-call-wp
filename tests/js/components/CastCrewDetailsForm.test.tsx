import {useState} from 'react';
import {fireEvent, render, screen} from '@testing-library/react';
import CastCrewDetailsForm, {type CastCrewDetailsValues} from '@js/components/CastCrewDetailsForm';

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

function Wrapper({initial}: {initial?: Partial<CastCrewDetailsValues>}) {
    const [values, setValues] = useState<CastCrewDetailsValues>({
        name_first: '',
        name_last: '',
        self_title: '',
        birthday: '',
        hometown: '',
        fun_fact: '',
        website_link: '',
        instagram_link: '',
        facebook_link: '',
        twitter_link: '',
        ...initial,
    });

    return <CastCrewDetailsForm values={values} onChange={setValues} />;
}

describe('CastCrewDetailsForm', () => {
    it('renders required fields, Links & Social fieldset, and updates hidden birthday input', () => {
        const {container} = render(
            <Wrapper initial={{name_first: 'Jane', name_last: 'Doe', self_title: 'Director'}} />
        );

        expect(screen.getByLabelText(/First Name/)).toBeRequired();
        expect(screen.getByLabelText(/Last Name/)).toBeRequired();
        expect(screen.getByLabelText(/Title/)).toBeRequired();
        expect(screen.getByRole('group', {name: 'Links & Social'})).toBeInTheDocument();

        const birthdayInput = screen.getByLabelText(/Birthday/);
        fireEvent.change(birthdayInput, {target: {value: '08/19/1990'}});

        expect(container.querySelector('input[type="hidden"][name="ccwp_birthday"]')).toHaveValue('1990-08-19');
    });
});
