import { FormEvent, useEffect, useState } from 'react';

type LoginResponse = {
    authenticated?: boolean;
    twoFactorRequired?: boolean;
    error?: string;
};

export const Login = () => {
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
            const response = await fetch('/manage/api/login', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    username: String(data.get('username') ?? ''),
                    password: String(data.get('password') ?? ''),
                    _remember_me: data.get('_remember_me') === 'on',
                }),
            });
            const body = await response.json() as LoginResponse;

            if (body.twoFactorRequired) {
                window.location.assign('/manage/2fa');
                return;
            }
            if (!response.ok || !body.authenticated) {
                setError(body.error || 'Invalid credentials.');
                setSubmitting(false);
                return;
            }
            window.location.assign('/manage/dashboard');
        } catch {
            setError('Unable to sign in.');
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
                    {error ? <div className="alert alert-danger">{error}</div> : null}

                    <form onSubmit={onSubmit}>
                        <div className="input-group mb-1">
                            <div className="form-floating">
                                <input id="loginUsername" type="text" name="username" className="form-control" placeholder="" autoComplete="username" required />
                                <label htmlFor="loginUsername">Username</label>
                            </div>
                            <div className="input-group-text">
                                <span className="fa-solid fa-user"></span>
                            </div>
                        </div>
                        <div className="input-group mb-1">
                            <div className="form-floating">
                                <input id="loginPassword" type="password" name="password" className="form-control" placeholder="" autoComplete="current-password" required />
                                <label htmlFor="loginPassword">Password</label>
                            </div>
                            <div className="input-group-text">
                                <span className="fa-solid fa-lock"></span>
                            </div>
                        </div>
                        <div className="row">
                            <div className="col-8 d-inline-flex align-items-center">
                                <div className="form-check">
                                    <input className="form-check-input" type="checkbox" name="_remember_me" value="on" id="loginRemember" />
                                    <label className="form-check-label" htmlFor="loginRemember">Remember Me</label>
                                </div>
                            </div>
                            <div className="col-4">
                                <div className="d-grid gap-2">
                                    <button type="submit" className="btn btn-primary" disabled={submitting}>Sign In</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    );
};
