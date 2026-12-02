import { FormEvent, useEffect, useState } from 'react';

type SettingsResponse = {
    enabled?: boolean;
    qrDataUri?: string | null;
    secret?: string | null;
    backupCodes?: string[] | null;
    message?: string;
    error?: string;
};

export const TwoFactorSettings = () => {
    const [settings, setSettings] = useState<SettingsResponse | null>(null);
    const [error, setError] = useState('');
    const [message, setMessage] = useState('');

    const load = () => {
        fetch('/manage/api/security/two-factor', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then((response) => response.json())
            .then((data: SettingsResponse) => {
                setSettings(data);
                setError('');
            })
            .catch(() => setError('Unable to load two-factor settings.'));
    };

    useEffect(() => {
        load();
    }, []);

    const post = async (url: string, body?: Record<string, string>) => {
        setError('');
        setMessage('');
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(body ?? {}),
        });
        const data = await response.json() as SettingsResponse;
        if (!response.ok) {
            setError(data.error || 'Request failed.');
            return;
        }
        setMessage(data.message || '');
        setSettings((current) => ({ ...current, ...data }));
        if (!data.qrDataUri && !data.secret) {
            load();
        }
    };

    const onEnable = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const data = new FormData(event.currentTarget);
        void post('/manage/api/security/two-factor/enable', {
            auth_code: String(data.get('auth_code') ?? ''),
        });
    };

    const onDisable = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const data = new FormData(event.currentTarget);
        void post('/manage/api/security/two-factor/disable', {
            password: String(data.get('password') ?? ''),
        });
    };

    if (!settings) {
        return error ? <div className="alert alert-danger">{error}</div> : null;
    }

    return (
        <div className="container-fluid cms-copy">
            {error ? <div className="alert alert-danger">{error}</div> : null}
            {message ? <div className="alert alert-success">{message}</div> : null}
            {settings.backupCodes?.length ? (
                <div className="alert alert-warning">
                    <strong>Store these backup codes now.</strong> They will not be shown again.
                    <ul className="mb-0 mt-2 font-monospace">
                        {settings.backupCodes.map((code) => <li key={code}>{code}</li>)}
                    </ul>
                </div>
            ) : null}

            {settings.enabled ? (
                <>
                    <div className="card card-outline card-success mb-3">
                        <div className="card-body">
                            <p className="mb-0">Two-factor authentication is <strong>enabled</strong>.</p>
                        </div>
                    </div>
                    <div className="card mb-3">
                        <div className="card-header"><h3 className="card-title">Backup codes</h3></div>
                        <div className="card-body">
                            <p>Generate a new set of one-time backup codes. Previous codes will stop working.</p>
                            <button type="button" className="btn btn-outline-primary" onClick={() => void post('/manage/api/security/two-factor/regenerate-backup-codes')}>
                                Regenerate backup codes
                            </button>
                        </div>
                    </div>
                    <div className="card card-outline card-danger">
                        <div className="card-header"><h3 className="card-title">Disable two-factor authentication</h3></div>
                        <div className="card-body">
                            <form onSubmit={onDisable}>
                                <div className="mb-3">
                                    <label htmlFor="password" className="form-label">Confirm with your password</label>
                                    <input type="password" className="form-control" id="password" name="password" autoComplete="current-password" required />
                                </div>
                                <button type="submit" className="btn btn-danger">Disable 2FA</button>
                            </form>
                        </div>
                    </div>
                </>
            ) : (
                <div className="card card-outline card-primary">
                    <div className="card-header"><h3 className="card-title">Enable authenticator app</h3></div>
                    <div className="card-body">
                        <p>Scan this QR code with Google Authenticator, 1Password, Authy, or a similar app.</p>
                        {settings.qrDataUri ? <div className="mb-3"><img src={settings.qrDataUri} alt="Two-factor QR code" width="220" height="220" /></div> : null}
                        <p className="text-muted">Or enter this secret manually:</p>
                        <p className="font-monospace"><strong>{settings.secret}</strong></p>
                        <form onSubmit={onEnable} className="mt-4">
                            <div className="mb-3" style={{ maxWidth: 320 }}>
                                <label htmlFor="authCode" className="form-label">Enter a code from the app to confirm</label>
                                <input type="text" className="form-control" id="authCode" name="auth_code" autoComplete="one-time-code" inputMode="numeric" required />
                            </div>
                            <button type="submit" className="btn btn-primary">Enable 2FA</button>
                        </form>
                    </div>
                </div>
            )}
        </div>
    );
};
