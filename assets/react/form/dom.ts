import useFormStore from './store';

import { Text } from './type/text';
import { Choice } from './type/choice';
import { Checkbox } from './type/checkbox';
import { Textarea } from './type/textarea';
import { Wysiwyg } from './type/wysiwyg';
import { ModelFieldCollection } from './collection/modelFieldForm';
import { PageBlockItemCollection } from './collection/pageBlockItemForm';
import { ContentBlocks } from './type/contentBlocks';
import { ComponentType } from 'react';

export const getType = (field: any) => {
    const type = field?.type === 'collection' ? field.entry?.type : field?.type;
    const types = {
        text: Text,
        choice: Choice,
        checkbox: Checkbox,
        textarea: Textarea,
        wysiwyg: Wysiwyg,
        email: Text,
        password: Text,
        hidden: Text,
        date: Text,
        datetime: Text,
        model_field_form: ModelFieldCollection,
        page_block_item_form: PageBlockItemCollection,
        content_blocks: ContentBlocks,
    };
    return (types[type as keyof typeof types] || Text) as ComponentType<{ keys: Array<string> }>;
};

export const getInfo = (keys: Array<string>) => {
    let { schema, data, errors } = useFormStore();
    const rootName = schema.name || '';

    keys.forEach((key) => {
        if (!schema) {
            return;
        }
        if (schema.type === 'collection' && /^\d+$/.test(String(key))) {
            schema = schema.entry;
            return;
        }
        schema = (schema.fields || {})[key];
    });
    const last = keys[keys.length - 1];
    if (schema && schema.type === 'collection' && schema.entry?.type) {
        schema = { ...schema, type: schema.entry.type };
    }
    if (schema && keys.some((key) => /^\d+$/.test(String(key))) && ['widget', 'label', 'field', 'constraints', 'title', 'id'].includes(last)) {
        schema = Object.assign({}, schema, { label: null });
    }

    let value = data;
    keys.forEach((key) => {
        value = value == null ? undefined : value[key];
    });

    const wanted = keys.map(String);
    errors = (errors || []).filter((item: any) => {
        const parts = keysFromName(item.path);
        return parts.length === wanted.length && parts.every((part, i) => part === wanted[i]);
    }).map((item: any) => item.message);

    const parts = [rootName, ...keys].filter((part) => part !== '' && part != null);

    return {
        schema: schema || {},
        id: parts.join('_'),
        name: parts.reduce((acc, part) => (acc ? acc + '[' + part + ']' : part), ''),
        value,
        errors,
    };
};

let ignoreChanges = false;

export const beginDrag = () => {
    ignoreChanges = true;
};

export const endDrag = () => {
    window.setTimeout(() => {
        ignoreChanges = false;
        const { update, errors } = useFormStore.getState();
        update({ errors });
    }, 50);
};

const blockFileName = (title: string) => {
    const slug = title.trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    return slug ? `block-${slug}.twig` : '';
};

export const applyChange = (el: HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement) => {
    if (ignoreChanges) {
        return;
    }

    const { data, update, validate, schema } = useFormStore.getState();

    const keys = keysFromName(el.name);
    if (!keys.length) {
        return;
    }

    const next = Array.isArray(data) ? [...data] : { ...(data ?? {}) };
    let object: any = next;
    for (let i = 0; i < keys.length - 1; i++) {
        const key = keys[i];
        const child = object[key];
        const copy = child == null || typeof child !== 'object'
            ? (/^\d+$/.test(String(keys[i + 1])) ? [] : {})
            : (Array.isArray(child) ? [...child] : { ...child });
        object[key] = copy;
        object = copy;
    }

    if (el instanceof HTMLInputElement && el.type === 'checkbox') {
        object[keys[keys.length - 1]] = el.checked;
    } else if (el instanceof HTMLInputElement && el.type === 'number') {
        object[keys[keys.length - 1]] = el.value === '' ? null : Number(el.value);
    } else if (el instanceof HTMLSelectElement && el.multiple) {
        object[keys[keys.length - 1]] = Array.from(el.selectedOptions).map((option) => option.value);
    } else {
        object[keys[keys.length - 1]] = el.value;
    }

    if (keys.length === 1 && keys[0] === 'title' && schema?.fields?.fileName) {
        next.fileName = blockFileName(String(next.title ?? ''));
    }

    update({ data: next });
    validate();
};

const keysFromName = (fieldName: string) => {
    const { schema } = useFormStore.getState();
    
    const keys = String(fieldName ?? '').split(/[.\[\]]/).filter((part) => part !== '' && part != null);
    if (schema && keys[0] === schema.name) {
        keys.shift();
    }
    return keys;
};