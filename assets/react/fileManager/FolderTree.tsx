import type { AssetTreeNode } from './types';

type FolderTreeProps = {
    node: AssetTreeNode;
    currentPath: string;
    depth?: number;
    onSelect: (path: string) => void;
};

export const FolderTree = ({ node, currentPath, depth = 0, onSelect }: FolderTreeProps) => {
    const selected = currentPath === node.path;
    const paddingLeft = depth * 0.85 + 0.5;

    return (
        <>
            <button
                type="button"
                className={`file-manager-folder-item w-100 text-start border-0 bg-transparent py-1 px-2 rounded-1${selected ? ' active' : ''}`}
                style={{ paddingLeft: `${paddingLeft}rem` }}
                onClick={() => onSelect(node.path)}
            >
                <i className="fa-regular fa-folder me-1 text-warning" aria-hidden="true" />
                <span className="text-truncate">{node.name}</span>
            </button>
            {node.children.map((child) => (
                <FolderTree
                    key={child.path}
                    node={child}
                    currentPath={currentPath}
                    depth={depth + 1}
                    onSelect={onSelect}
                />
            ))}
        </>
    );
};