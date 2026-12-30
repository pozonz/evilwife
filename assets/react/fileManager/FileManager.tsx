import { useCallback, useEffect, useRef, useState } from 'react';

import { createAssetFolder, deleteAssets, fetchAssetList, fetchAssetTree, uploadAssets } from './api';
import { FolderTree } from './FolderTree';
import type { AssetEntry, AssetTreeNode, FileManagerSelectionMode } from './types';

type FileManagerProps = {
    selectionMode?: FileManagerSelectionMode;
    initialPath?: string;
    onSelect?: (files: AssetEntry[]) => void;
};

const isImage = (entry: AssetEntry) => (entry.mime ?? '').startsWith('image/');

export const FileManager = ({
    selectionMode = 'browse',
    initialPath = '',
    onSelect,
}: FileManagerProps) => {
    const [tree, setTree] = useState<AssetTreeNode | null>(null);
    const [path, setPath] = useState(initialPath);
    const [label, setLabel] = useState('Home');
    const [files, setFiles] = useState<AssetEntry[]>([]);
    const [loading, setLoading] = useState(true);
    const [dragOver, setDragOver] = useState(false);
    const [selected, setSelected] = useState<AssetEntry[]>([]);
    const [filter, setFilter] = useState('');
    const fileInputRef = useRef<HTMLInputElement>(null);

    const loadTree = useCallback(async () => {
        const data = await fetchAssetTree();
        setTree(data.tree);
    }, []);

    const loadFiles = useCallback(async (nextPath: string) => {
        setLoading(true);
        const data = await fetchAssetList(nextPath);
        setPath(data.path);
        setLabel(data.label);
        setFiles(data.items);
        setSelected([]);
        setLoading(false);
    }, []);

    useEffect(() => {
        void loadTree();
    }, [loadTree]);

    useEffect(() => {
        void loadFiles(initialPath);
    }, [initialPath, loadFiles]);

    const refresh = () => {
        void loadTree();
        void loadFiles(path);
    };

    const toggleSelected = (file: AssetEntry) => {
        if (selectionMode === 'browse') {
            return;
        }
        if (selectionMode === 'single') {
            const next = [file];
            setSelected(next);
            onSelect?.(next);
            return;
        }
        setSelected((current) => {
            const exists = current.some((item) => item.path === file.path);
            const next = exists ? current.filter((item) => item.path !== file.path) : [...current, file];
            onSelect?.(next);
            return next;
        });
    };

    const isSelected = (file: AssetEntry) => selected.some((item) => item.path === file.path);

    const handleUpload = async (fileList: FileList | File[]) => {
        const list = Array.from(fileList);
        if (list.length === 0) {
            return;
        }
        await uploadAssets(path, list);
        refresh();
    };

    const handleDelete = async (file: AssetEntry) => {
        await deleteAssets([file.path]);
        refresh();
    };

    const handleAddSubfolder = async () => {
        const name = window.prompt('Subfolder name');
        if (!name?.trim()) {
            return;
        }
        const response = await createAssetFolder(path, name.trim());
        if (response.ok) {
            refresh();
            const payload = await response.json();
            if (payload.path) {
                void loadFiles(String(payload.path));
            }
        }
    };

    const filteredTree = filter.trim() === '' || !tree
        ? tree
        : filterTree(tree, filter.trim().toLowerCase());

    const visibleFiles = files;

    return (
        <div className="file-manager card shadow-sm border">
            <div className="row g-0">
                <div className="col-12 col-md-4 col-lg-3 border-end file-manager-sidebar bg-body-tertiary">
                    <div className="p-2 border-bottom">
                        <FolderSearch filter={filter} onChange={setFilter} />
                    </div>
                    <div className="file-manager-tree p-2">
                        {filteredTree ? (
                            <FolderTree node={filteredTree} currentPath={path} onSelect={(next) => void loadFiles(next)} />
                        ) : (
                            <p className="small text-body-secondary mb-0 px-2">No folders match your search.</p>
                        )}
                    </div>
                </div>
                <div className="col-12 col-md-8 col-lg-9">
                    <div className="d-flex align-items-center justify-content-between gap-2 p-3 border-bottom">
                        <h2 className="h6 mb-0 fw-semibold">{label}</h2>
                        <button type="button" className="btn btn-light border btn-sm" onClick={() => void handleAddSubfolder()}>
                            Add subfolder
                        </button>
                    </div>

                    <div className="p-3">
                        <FileDropZone
                            dragOver={dragOver}
                            onDragOver={() => setDragOver(true)}
                            onDragLeave={() => setDragOver(false)}
                            onDrop={(dropped: FileList) => {
                                setDragOver(false);
                                void handleUpload(dropped);
                            }}
                            onBrowse={() => fileInputRef.current?.click()}
                        />
                        <input
                            ref={fileInputRef}
                            type="file"
                            multiple
                            className="d-none"
                            onChange={(event) => {
                                if (event.target.files) {
                                    void handleUpload(event.target.files);
                                    event.target.value = '';
                                }
                            }}
                        />

                        {loading ? (
                            <p className="small text-body-secondary mt-3 mb-0">Loading…</p>
                        ) : (
                            <div className="file-manager-grid mt-3">
                                {visibleFiles.map((file) => (
                                    <article
                                        key={file.path}
                                        className={`file-manager-card${isSelected(file) ? ' is-selected' : ''}${selectionMode !== 'browse' ? ' selectable' : ''}`}
                                        onClick={() => toggleSelected(file)}
                                        onKeyDown={(event) => {
                                            if (event.key === 'Enter' || event.key === ' ') {
                                                event.preventDefault();
                                                toggleSelected(file);
                                            }
                                        }}
                                        role={selectionMode !== 'browse' ? 'button' : undefined}
                                        tabIndex={selectionMode !== 'browse' ? 0 : undefined}
                                    >
                                        <div className="file-manager-thumb">
                                            {isImage(file) && file.url ? (
                                                <img src={file.url} alt="" />
                                            ) : (
                                                <i className="fa-regular fa-file-lines" aria-hidden="true" />
                                            )}
                                        </div>
                                        <div className="file-manager-card-body">
                                            <div className="file-manager-card-title text-truncate" title={file.name}>
                                                {file.name}
                                            </div>
                                            <div className="file-manager-card-actions">
                                                <span className="file-manager-status" title="Published" aria-hidden="true" />
                                                <button
                                                    type="button"
                                                    className="btn btn-link btn-sm p-0 text-body-secondary"
                                                    aria-label={`Edit ${file.name}`}
                                                    onClick={(event) => {
                                                        event.stopPropagation();
                                                    }}
                                                >
                                                    <i className="fa-solid fa-pencil" aria-hidden="true" />
                                                </button>
                                                <button
                                                    type="button"
                                                    className="btn btn-link btn-sm p-0 text-danger"
                                                    aria-label={`Delete ${file.name}`}
                                                    onClick={(event) => {
                                                        event.stopPropagation();
                                                        void handleDelete(file);
                                                    }}
                                                >
                                                    <i className="fa-solid fa-xmark" aria-hidden="true" />
                                                </button>
                                            </div>
                                            <textarea
                                                className="form-control form-control-sm file-manager-meta"
                                                readOnly
                                                rows={2}
                                                value={file.id ?? ''}
                                                aria-label="Asset reference"
                                                onClick={(event) => event.stopPropagation()}
                                            />
                                        </div>
                                    </article>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
};

const filterTree = (node: AssetTreeNode, query: string): AssetTreeNode | null => {
    const nameMatches = node.name.toLowerCase().includes(query);
    const children = node.children
        .map((child) => filterTree(child, query))
        .filter((child): child is AssetTreeNode => child !== null);

    if (nameMatches || children.length > 0) {
        return { ...node, children: nameMatches ? node.children : children };
    }

    return null;
};

const FolderSearch = ({ filter, onChange }: { filter: string; onChange: (value: string) => void }) => (
    <div className="input-group input-group-sm">
        <span className="input-group-text bg-body border-end-0">
            <i className="fa-solid fa-magnifying-glass text-body-secondary" aria-hidden="true" />
        </span>
        <input
            type="search"
            className="form-control border-start-0"
            placeholder="Search folders"
            value={filter}
            onChange={(event) => onChange(event.target.value)}
        />
    </div>
);

const FileDropZone = ({
    dragOver,
    onDragOver,
    onDragLeave,
    onDrop,
    onBrowse,
}: {
    dragOver: boolean;
    onDragOver: () => void;
    onDragLeave: () => void;
    onDrop: (files: FileList) => void;
    onBrowse: () => void;
}) => (
    <div
        className={`file-manager-dropzone${dragOver ? ' is-dragover' : ''}`}
        onDragOver={(event) => {
            event.preventDefault();
            onDragOver();
        }}
        onDragLeave={(event) => {
            event.preventDefault();
            onDragLeave();
        }}
        onDrop={(event) => {
            event.preventDefault();
            if (event.dataTransfer.files.length > 0) {
                onDrop(event.dataTransfer.files);
            }
        }}
    >
        <button type="button" className="btn btn-link text-decoration-none p-0" onClick={onBrowse}>
            <i className="fa-regular fa-file fa-2x text-body-secondary d-block mb-2" aria-hidden="true" />
            Drop files here to upload
        </button>
    </div>
);