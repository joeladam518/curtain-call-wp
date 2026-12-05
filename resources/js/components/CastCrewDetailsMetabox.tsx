import {type FC, useCallback, useEffect, useRef, useState} from 'react';
import {type CastCrewDetails} from '../types/metaboxes';
import {buildCastCrewTitle} from '../utils/auto-title';
import {dateToFormat} from '../utils/dates';
import CastCrewDetailsForm, {type CastCrewDetailsValues} from './CastCrewDetailsForm';

export type CastCrewDetailsMetaboxProps = {
    initialDetails?: CastCrewDetails | null | undefined;
};

function syncClassicTitleInput(title: string): void {
    const titleInput = document.getElementById('title') as HTMLInputElement | null;
    if (!titleInput) {
        return;
    }

    titleInput.value = title;
    const promptLabel = document.getElementById('title-prompt-text');
    if (promptLabel) {
        promptLabel.classList.toggle('screen-reader-text', title.trim() !== '');
    }
}

const CastCrewDetailsMetabox: FC<CastCrewDetailsMetaboxProps> = ({initialDetails}) => {
    const [values, setValues] = useState<CastCrewDetailsValues>(() => ({
        name_first: initialDetails?.name_first || '',
        name_last: initialDetails?.name_last || '',
        self_title: initialDetails?.self_title || '',
        birthday: dateToFormat(initialDetails?.birthday, {input: 'yyyy-MM-dd', output: 'MM/dd/yyyy'}) || '',
        hometown: initialDetails?.hometown || '',
        fun_fact: initialDetails?.fun_fact || '',
        website_link: initialDetails?.website_link || '',
        instagram_link: initialDetails?.instagram_link || '',
        facebook_link: initialDetails?.facebook_link || '',
        twitter_link: initialDetails?.twitter_link || '',
    }));

    const autoFillTitleRef = useRef<boolean>(false);

    useEffect(() => {
        const titleInput = document.getElementById('title') as HTMLInputElement | null;
        if (!titleInput) {
            return;
        }

        autoFillTitleRef.current = titleInput.value.trim() === '';

        const handleManualTitleInput = () => {
            autoFillTitleRef.current = titleInput.value.trim() === '';
        };

        titleInput.addEventListener('input', handleManualTitleInput);

        return () => {
            titleInput.removeEventListener('input', handleManualTitleInput);
        };
    }, []);

    const handleChange = useCallback((
        nextValues: CastCrewDetailsValues,
        changedField: keyof CastCrewDetailsValues
    ) => {
        setValues(nextValues);

        if (
            autoFillTitleRef.current &&
            (changedField === 'name_first' || changedField === 'name_last')
        ) {
            const nextTitle = buildCastCrewTitle(nextValues.name_first, nextValues.name_last);
            syncClassicTitleInput(nextTitle);
        }
    }, []);

    return (
        <div className="ccwp-react-metabox">
            <CastCrewDetailsForm
                values={values}
                onChange={handleChange}
                renderHiddenInputs={true}
            />
        </div>
    );
};

CastCrewDetailsMetabox.displayName = 'CastCrewDetailsMetabox';

export default CastCrewDetailsMetabox;
