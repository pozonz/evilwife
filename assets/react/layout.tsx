import { useEffect, useMemo, useState } from 'react';
import { Link, Outlet, useLocation } from 'react-router-dom';

type CmsSectionNav = {
    id: string;
    title: string;
    icon: string | null;
};

type ModelItem = {
    id: string;
    title: string;
    accesses: string[];
};

const RESERVED_CMS_SECTION_IDS = new Set(['admin', 'assets']);

const fetchJson = async <T,>(url: string, fallback: T): Promise<T> => {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });
    if (!response.ok) {
        return fallback;
    }
    return response.json() as Promise<T>;
};

export const CmsLayout = () => {
    const location = useLocation();
    const [cmsSections, setCmsSections] = useState<CmsSectionNav[]>([]);
    const [models, setModels] = useState<ModelItem[]>([]);

    useEffect(() => {
        document.body.className = 'bg-body-tertiary';
        return () => {
            document.body.className = '';
        };
    }, []);

    useEffect(() => {
        let cancelled = false;

        Promise.all([
            fetchJson<CmsSectionNav[]>('/manage/api/cms-sections', []),
            fetchJson<ModelItem[]>('/manage/api/models', []),
        ]).then(([nextCmsSections, nextModels]) => {
            if (cancelled) {
                return;
            }
            setCmsSections(Array.isArray(nextCmsSections) ? nextCmsSections : []);
            setModels(Array.isArray(nextModels) ? nextModels : []);
        }).catch(() => {
            if (!cancelled) {
                setCmsSections([]);
                setModels([]);
            }
        });

        return () => {
            cancelled = true;
        };
    }, [location.pathname]);

    const path = location.pathname.replace(/^\/manage\/?/, '');
    const parts = path === '' ? [] : path.split('/');

    const cmsSectionId = useMemo(() => {
        const segment = parts[0] ? String(parts[0]) : null;
        if (segment) {
            if (RESERVED_CMS_SECTION_IDS.has(segment)) {
                return segment;
            }
            const match = cmsSections.find((item) => String(item.id) === segment);
            if (match) {
                return String(match.id);
            }
            if (cmsSections.length === 0) {
                return segment;
            }
        }
        return cmsSections[0] ? String(cmsSections[0].id) : null;
    }, [cmsSections, parts[0]]);

    const dataModels = useMemo(() => {
        if (!cmsSectionId) {
            return [];
        }
        return models.filter((model) => (model.accesses ?? []).map(String).includes(cmsSectionId));
    }, [cmsSectionId, models]);

    const modelId = useMemo(() => {
        if (!cmsSectionId || !parts[1] || cmsSectionId !== String(parts[0] ?? '')) {
            return null;
        }
        const match = dataModels.find((model) => String(model.id) === String(parts[1]));
        return match ? String(match.id) : null;
    }, [dataModels, cmsSectionId, parts[0], parts[1]]);

    const modelsSelected = Boolean(cmsSectionId && (path === `${cmsSectionId}/models` || path.startsWith(`${cmsSectionId}/model/`)));
    const modelBlocksSelected = Boolean(cmsSectionId && (path === `${cmsSectionId}/model-blocks` || path.startsWith(`${cmsSectionId}/model-block/`)));
    const cmsSectionsToolSelected = Boolean(cmsSectionId && (path === `${cmsSectionId}/cms-sections` || path.startsWith(`${cmsSectionId}/cms-section/`)));
    const hideTreeNav = cmsSectionId === 'assets';

    return (
        <div className="d-flex flex-row align-items-stretch min-vh-100">
            <nav className="cms-nav-icons bg-dark flex-shrink-0 overflow-y-auto align-self-stretch" aria-label="Primary">
                <a className="cms-logo d-flex flex-column align-items-center justify-content-center text-white text-decoration-none" href="#" title="Evil Wife">
                    <span className="cms-logo-mark d-inline-flex align-items-center justify-content-center fw-bold lh-1" aria-hidden="true">Evil</span>
                    <span className="visually-hidden">Evil Wife</span>
                </a>
                <ul className="nav flex-column">
                    {cmsSections.map((item) => {
                        const selected = cmsSectionId === String(item.id);
                        return (
                            <li className="nav-item" key={item.id}>
                                <Link className={`nav-link${selected ? ' active' : ''}`} to={`/manage/${item.id}`} aria-current={selected ? 'page' : undefined}>
                                    {item.icon ? <i className={`${item.icon} nav-icon`} aria-hidden="true"></i> : null}
                                    {item.title}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <div className="d-flex flex-column flex-grow-1 min-w-0 min-vh-100">
                <header className="navbar navbar-expand bg-body border-bottom shadow-sm px-3">
                    <div className="navbar-nav ms-auto flex-row flex-wrap small">
                        <a className="nav-link px-0" href="#">My site</a>
                        <span className="nav-link px-0 sep opacity-50">/</span>
                        <a className="nav-link px-0" href="#">Change Password</a>
                        <span className="nav-link px-0 sep opacity-50">/</span>
                        <a className="nav-link px-0" href="/manage/logout">Logout</a>
                    </div>
                </header>

                <div className="d-flex flex-grow-1 min-h-0">
                    {!hideTreeNav ? (
                    <nav className="cms-nav-tree bg-body border-end p-3 flex-shrink-0 overflow-y-auto" id="cmsNavTree">
                        {cmsSectionId === 'admin' ? (
                            <>
                                <div className="cms-nav-heading text-uppercase fw-bold text-body-secondary mb-0">Tools</div>
                                <ul className="nav flex-column flex-nowrap w-100">
                                    <li className="nav-item w-100">
                                        <Link className={`nav-link px-1 text-reset text-decoration-none rounded-1${modelsSelected ? ' active fw-semibold bg-body-secondary' : ''}`} to={`/manage/${cmsSectionId}/models`} aria-current={modelsSelected ? 'page' : undefined}>Models</Link>
                                    </li>
                                    <li className="nav-item w-100">
                                        <Link className={`nav-link px-1 text-reset text-decoration-none rounded-1${modelBlocksSelected ? ' active fw-semibold bg-body-secondary' : ''}`} to={`/manage/${cmsSectionId}/model-blocks`} aria-current={modelBlocksSelected ? 'page' : undefined}>Model blocks</Link>
                                    </li>
                                    <li className="nav-item w-100">
                                        <Link className={`nav-link px-1 text-reset text-decoration-none rounded-1${cmsSectionsToolSelected ? ' active fw-semibold bg-body-secondary' : ''}`} to={`/manage/${cmsSectionId}/cms-sections`} aria-current={cmsSectionsToolSelected ? 'page' : undefined}>CMS sections</Link>
                                    </li>
                                </ul>
                            </>
                        ) : null}
                        <div className={`cms-nav-heading text-uppercase fw-bold text-body-secondary mb-0${cmsSectionId === 'admin' ? ' mt-4' : ''}`}>Data</div>
                        <ul className="nav flex-column flex-nowrap w-100">
                            {dataModels.map((model) => {
                                const selected = modelId === String(model.id);
                                return (
                                    <li className="nav-item w-100" key={model.id}>
                                        <Link className={`nav-link px-1 text-reset text-decoration-none rounded-1${selected ? ' active fw-semibold bg-body-secondary' : ''}`} to={`/manage/${cmsSectionId}/${model.id}`} aria-current={selected ? 'page' : undefined}>
                                            {model.title}
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    </nav>
                    ) : null}

                    <main className="d-flex flex-column flex-grow-1 min-w-0 bg-body">
                        <div className="cms-content d-flex flex-column flex-grow-1">
                            <div className="flex-grow-1 cms-copy">
                                <Outlet />
                            </div>

                            <footer className="mt-4 pt-3 small text-body-secondary">
                                &copy; 2010 - {new Date().getFullYear()} Evil &middot; evil@evilwife.co.nz
                            </footer>
                        </div>
                    </main>
                </div>
            </div>
        </div>
    );
};