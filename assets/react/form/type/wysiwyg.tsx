import { useEffect, useRef } from 'react';
import '../../../library/redactor/redactor.js';
import '../../../library/redactor/redactor.css';
import { applyChange, getInfo } from '../dom';

export const Wysiwyg = ({ keys = [], label }: { keys: Array<string>; label?: string }) => {
    const { schema, id, name, value, errors } = getInfo(keys);
    const ref = useRef<HTMLTextAreaElement>(null);
    const valueRef = useRef(value ?? '');
    valueRef.current = value ?? '';

    useEffect(() => {
        const element = ref.current;
        if (!element) {
            return;
        }

        element.value = valueRef.current;
        let alive = true;
        window.Redactor(element, {
            minHeight: '300px',
            callbacks: {
                changed() {
                    if (alive) {
                        applyChange(element);
                    }
                },
            },
        });

        return () => {
            alive = false;
            window.Redactor(element, 'destroy');
        };
    }, [id]);

    return (
        <div className="mb-0 wysiwyg">
            <label className="form-label" htmlFor={id}>{label ?? schema.label}</label>
            <textarea
                ref={ref}
                id={id}
                name={name}
                defaultValue={value ?? ''}
            />
            <div className={errors.length ? 'invalid-feedback d-block' : 'invalid-feedback d-none'}>
                {errors.map((message: string) => (
                    <div key={message}>{message}</div>
                ))}
            </div>
        </div>
    );
};
