import { FormEvent, useEffect, useState } from 'react';

type TwoFactorResponse = {
    authenticated?: boolean;
    error?: string;
};

export const TwoFactor = () => {
    const [error, setError] = useState('');
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        document.body.className = 'login-page bg-body-secondary';
        return () => {
            document.body.className = '';
        };
    }, []);

    const onSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const data = new FormData(event.currentTarget);
        setError('');
        setSubmitting(true);

        try {
            const response = await fetch('/manage/2fa_check', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    _auth_code: String(data.get('_auth_code') ?? ''),
                }),
            });
            const body = await response.json() as TwoFactorResponse;
            if (!response.ok || !body.authenticated) {
                setError(body.error || 'Invalid authentication code.');
                setSubmitting(false);
                return;
            }
            window.location.assign('/manage/dashboard');
        } catch {
            setError('Unable to verify the code.');
            setSubmitting(false);
        }
    };

    return (
        <main className="login-box">
            <div className="card card-outline card-primary">
                <div className="card-header">
                    <h1 className="mb-0 text-center"><b>Evil</b> Wife</h1>
                </div>
                <div className="card-body login-card-body">
                    <p className="login-box-msg">Enter the code from your authenticator app</p>
                    {error ? <div className="alert alert-danger">{error}</div> : null}

                    <form onSubmit={onSubmit}>
                        <div className="input-group mb-3">
                            <div className="form-floating">
                                <input
                                    id="authCode"
                                    type="text"
                                    name="_auth_code"
                                    className="form-control"
                                    autoComplete="one-time-code"
                                    inputMode="numeric"
                                    required
                                />
                                <label htmlFor="authCode">Authentication code</label>
                            </div>
                            <div className="input-group-text">
                                <span className="fa-solid fa-shield-halved"></span>
                            </div>
                        </div>
                        <div className="d-grid gap-2">
                            <button type="submit" className="btn btn-primary" disabled={submitting}>Verify</button>
                        </div>
                    </form>

                    <p className="mt-3 mb-0">
                        <a href="/manage/logout">Cancel and sign out</a>
                    </p>
                </div>
            </div>
        </main>
    );
};
