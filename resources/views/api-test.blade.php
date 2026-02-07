@extends('layouts.app')

@section('title', 'API Test')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">API Test</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <h3 style="margin-top: 0;">Login</h3>
        <div class="row" style="flex-wrap: wrap;">
            <div style="flex: 1 1 220px;">
                <label class="label" for="api-base">API base</label>
                <input class="input" id="api-base" value="http://localhost:8080" />
            </div>
            <div style="flex: 1 1 220px;">
                <label class="label" for="api-email">Email</label>
                <input class="input" id="api-email" placeholder="admin@clinic.local" />
            </div>
            <div style="flex: 1 1 220px;">
                <label class="label" for="api-password">Password</label>
                <input class="input" id="api-password" type="password" placeholder="secret" />
            </div>
        </div>
        <div class="row" style="margin-top: 12px;">
            <button class="btn" id="api-login">Login</button>
            <button class="btn btn-secondary" id="api-logout">Logout</button>
        </div>
        <div style="margin-top: 16px;">
            <label class="label" for="api-token">Token</label>
            <input class="input" id="api-token" placeholder="Bearer token" />
            <div class="row" style="margin-top: 8px;">
                <button class="btn btn-secondary" id="api-save-token">Save token</button>
                <button class="btn btn-secondary" id="api-clear-token">Clear token</button>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <h3 style="margin-top: 0;">Quick GET</h3>
        <div class="row" style="flex-wrap: wrap;">
            <button class="btn btn-secondary" data-endpoint="/api/me">GET /api/me</button>
            <button class="btn btn-secondary" data-endpoint="/api/doctors">GET /api/doctors</button>
            <button class="btn btn-secondary" data-endpoint="/api/services">GET /api/services</button>
            <button class="btn btn-secondary" data-endpoint="/api/patients">GET /api/patients</button>
            <button class="btn btn-secondary" data-endpoint="/api/appointments">GET /api/appointments</button>
            <button class="btn btn-secondary" data-endpoint="/api/visits">GET /api/visits</button>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <h3 style="margin-top: 0;">Custom Request</h3>
        <div class="row" style="flex-wrap: wrap; align-items: end;">
            <div style="flex: 0 0 140px;">
                <label class="label" for="api-method">Method</label>
                <select class="input" id="api-method">
                    <option value="GET">GET</option>
                    <option value="POST">POST</option>
                    <option value="PUT">PUT</option>
                    <option value="DELETE">DELETE</option>
                </select>
            </div>
            <div style="flex: 1 1 360px;">
                <label class="label" for="api-path">Path</label>
                <input class="input" id="api-path" placeholder="/api/patients" />
            </div>
            <div style="flex: 1 1 420px;">
                <label class="label" for="api-body">JSON body (optional)</label>
                <textarea class="input" id="api-body" rows="4" placeholder='{"last_name":"Ivanov","first_name":"Ivan","phone":"+79990001122"}'></textarea>
            </div>
            <div>
                <button class="btn btn-secondary" id="api-run">Run</button>
            </div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top: 0;">Response</h3>
        <pre id="api-response" style="white-space: pre-wrap; background: #0f172a; color: #e2e8f0; padding: 16px; border-radius: 10px;">Ready.</pre>
    </div>

    <script>
        const tokenKey = 'clinic_api_token';
        const baseInput = document.getElementById('api-base');
        const emailInput = document.getElementById('api-email');
        const passInput = document.getElementById('api-password');
        const tokenInput = document.getElementById('api-token');
        const responseEl = document.getElementById('api-response');
        const pathInput = document.getElementById('api-path');
        const methodInput = document.getElementById('api-method');
        const bodyInput = document.getElementById('api-body');

        const loadToken = () => {
            const token = localStorage.getItem(tokenKey) || '';
            tokenInput.value = token;
            return token;
        };

        const saveToken = (token) => {
            localStorage.setItem(tokenKey, token);
            tokenInput.value = token;
        };

        const clearToken = () => {
            localStorage.removeItem(tokenKey);
            tokenInput.value = '';
        };

        const render = (data, status) => {
            const header = status ? `Status: ${status}\n\n` : '';
            responseEl.textContent = header + (typeof data === 'string' ? data : JSON.stringify(data, null, 2));
        };

        const apiFetch = async (path, options = {}) => {
            const base = baseInput.value.replace(/\/$/, '');
            const url = `${base}${path}`;
            const token = tokenInput.value.trim();

            const headers = {
                'Accept': 'application/json',
                ...(options.headers || {})
            };

            if (token) {
                headers['Authorization'] = `Bearer ${token}`;
            }

            const resp = await fetch(url, {
                ...options,
                headers,
            });

            let body;
            const text = await resp.text();
            try {
                body = JSON.parse(text);
            } catch (e) {
                body = text;
            }
            render(body, resp.status);
            return body;
        };

        document.getElementById('api-login').addEventListener('click', async () => {
            const email = emailInput.value.trim();
            const password = passInput.value.trim();
            if (!email || !password) {
                render('Email and password are required.');
                return;
            }

            const body = await apiFetch('/api/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, password })
            });

            if (body && body.token) {
                saveToken(body.token);
            }
        });

        document.getElementById('api-logout').addEventListener('click', async () => {
            await apiFetch('/api/logout', { method: 'POST' });
            clearToken();
        });

        document.getElementById('api-save-token').addEventListener('click', () => {
            const token = tokenInput.value.trim();
            if (token) {
                saveToken(token);
            }
        });

        document.getElementById('api-clear-token').addEventListener('click', () => {
            clearToken();
            render('Token cleared.');
        });

        document.querySelectorAll('button[data-endpoint]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const endpoint = btn.getAttribute('data-endpoint');
                await apiFetch(endpoint, { method: 'GET' });
            });
        });

        document.getElementById('api-run').addEventListener('click', async () => {
            const path = pathInput.value.trim();
            const method = methodInput.value;
            if (!path.startsWith('/')) {
                render('Path must start with /.');
                return;
            }

            let options = { method };
            const bodyRaw = bodyInput.value.trim();
            if (bodyRaw && method !== 'GET') {
                try {
                    const json = JSON.parse(bodyRaw);
                    options.headers = { 'Content-Type': 'application/json' };
                    options.body = JSON.stringify(json);
                } catch (e) {
                    render('Invalid JSON body.');
                    return;
                }
            }

            await apiFetch(path, options);
        });

        loadToken();
    </script>
@endsection
