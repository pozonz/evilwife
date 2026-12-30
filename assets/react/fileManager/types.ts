export type AssetEntryType = 'file' | 'directory';

export type AssetEntry = {
    name: string;
    type: AssetEntryType;
    path: string;
    modifiedAt: string | null;
    size?: number;
    mime?: string | null;
    url?: string | null;
    id?: string | null;
};

export type AssetListResponse = {
    path: string;
    segments: string[];
    label: string;
    items: AssetEntry[];
};

export type AssetTreeNode = {
    name: string;
    path: string;
    children: AssetTreeNode[];
};

export type AssetTreeResponse = {
    tree: AssetTreeNode;
};

export type FileManagerSelectionMode = 'browse' | 'single' | 'multiple';