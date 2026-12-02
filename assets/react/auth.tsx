import { useEffect, useState } from 'react';
import { Outlet } from 'react-router-dom';

type AuthState = 'loading' | 'ok' | 'denied' | 'twoFactor';

type SessionResponse = {
    authenticated?: boolean;
    twoFactorRequired?: boolean;
};

export const RequireAuth = () => {
    const [state, setState] = useState<AuthState>('loading');

    useEffect(() => {
        let cancelled = false;

        fetch('/manage/api/me', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then(async (response) => {
                const type = response.headers.get('content-type') ?? '';
                if (!response.ok || !type.includes('application/json')) {
                    return { authenticated: false };
                }
                return response.json() as Promise<SessionResponse>;
            })
            .then((data) => {
                if (cancelled) {
                    return;
                }
                if (data.twoFactorRequired) {
                    setState('twoFactor');
                    return;
                }
                setState(data.authenticated ? 'ok' : 'denied');
            })
            .catch(() => {
                if (!cancelled) {
                    setState('denied');
                }
            });

        return () => {
            cancelled = true;
        };
    }, []);

    useEffect(() => {
        if (state === 'denied') {
            window.location.replace('/manage/login');
        }
        if (state === 'twoFactor') {
            window.location.replace('/manage/2fa');
        }
    }, [state]);

    if (state !== 'ok') {
        return null;
    }

    return <Outlet />;
};
