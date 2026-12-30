import type { AssetListResponse, AssetTreeResponse } from './types';

export const fetchAssetTree = async (): Promise<AssetTreeResponse> => {
    const response = await fetch('/manage/api/assets/tree', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });
    if (!response.ok) {
        return { tree: { name: 'Home', path: '', children: [] } };
    }
    return response.json() as Promise<AssetTreeResponse>;
};

export const fetchAssetList = async (path: string): Promise<AssetListResponse> => {
    const params = new URLSearchParams();
    if (path) {
        params.set('path', path);
    }
    const query = params.toString();
    const response = await fetch(`/manage/api/assets/list${query ? `?${query}` : ''}`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });
    if (!response.ok) {
        return { path: '', segments: [], label: 'Home', items: [] };
    }
    return response.json() as Promise<AssetListResponse>;
};

export const uploadAssets = async (path: string, files: FileList | File[]): Promise<Response> => {
    const form = new FormData();
    form.set('path', path);
    Array.from(files).forEach((file) => form.append('files[]', file));

    return fetch('/manage/api/assets/upload', {
        method: 'POST',
        credentials: 'same-origin',
        body: form,
    });
};

export const deleteAssets = async (paths: string[]): Promise<Response> => {
    return fetch('/manage/api/assets/delete', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ paths }),
    });
};

export const createAssetFolder = async (path: string, name: string): Promise<Response> => {
    return fetch('/manage/api/assets/mkdir', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ path, name }),
    });
};