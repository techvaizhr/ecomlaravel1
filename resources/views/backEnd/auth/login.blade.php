<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $storeName = optional($generalsetting)->name ?? config('app.name', 'Admin Portal');
        $faviconPath = optional($generalsetting)->favicon ? asset($generalsetting->favicon) : asset('public/uploads/settings/favicon.png');
        $darkLogoPath = optional($generalsetting)->dark_logo ? asset($generalsetting->dark_logo) : asset('public/uploads/settings/logo.png');
        $whiteLogoPath = optional($generalsetting)->white_logo ? asset($generalsetting->white_logo) : $darkLogoPath;
    @endphp

    <link rel="shortcut icon" href="{{ $faviconPath }}" />
    <title>Admin Login | {{ $storeName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-dark: #070b14;
            --bg-panel: #0f172a;
            --accent: #6366f1;
            --accent-2: #10b981;
            --accent-hover: #4f46e5;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-light: #e2e8f0;
            --surface: #ffffff;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-dark);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
        }

        .auth-shell {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* Left Showcase Panel */
        .auth-hero {
            position: relative;
            flex: 1.15;
            background: radial-gradient(circle at 20% 20%, rgba(99, 102, 241, 0.22), transparent 45%),
                        radial-gradient(circle at 80% 80%, rgba(16, 185, 129, 0.16), transparent 45%),
                        linear-gradient(145deg, #070b14 0%, #0f172a 55%, #111827 100%);
            color: #f8fafc;
            padding: 48px 56px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .auth-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 36px 36px;
            pointer-events: none;
        }

        .glow-orb {
            position: absolute;
            border-radius: 9999px;
            filter: blur(70px);
            opacity: 0.45;
            pointer-events: none;
            animation: floatOrb 10s ease-in-out infinite alternate;
        }

        .glow-orb.orb-1 {
            width: 300px;
            height: 300px;
            background: #6366f1;
            top: -80px;
            right: -60px;
        }

        .glow-orb.orb-2 {
            width: 240px;
            height: 240px;
            background: #10b981;
            bottom: -60px;
            left: -40px;
            animation-delay: -5s;
        }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(-20px, 24px) scale(1.08); }
        }

        .hero-top {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .hero-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #fff;
        }

        .hero-brand img {
            max-height: 40px;
            max-width: 170px;
            object-fit: contain;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            font-size: 12px;
            font-weight: 600;
            color: #cbd5e1;
            backdrop-filter: blur(10px);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6);
            animation: pulseDot 2s infinite;
        }

        @keyframes pulseDot {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6); }
            70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 500px;
            margin: auto 0;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #818cf8;
            margin-bottom: 16px;
        }

        .hero-title {
            font-size: 38px;
            font-weight: 800;
            line-height: 1.18;
            letter-spacing: -0.02em;
            margin-bottom: 16px;
            background: linear-gradient(to right, #ffffff, #cbd5e1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-subtitle {
            font-size: 15px;
            line-height: 1.65;
            color: #94a3b8;
            margin-bottom: 32px;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .feature-card {
            padding: 16px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.09);
            backdrop-filter: blur(12px);
            transition: transform 0.2s ease, border-color 0.2s ease;
        }

        .feature-card:hover {
            transform: translateY(-2px);
            border-color: rgba(129, 140, 248, 0.4);
        }

        .feature-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(99, 102, 241, 0.18);
            color: #a5b4fc;
            margin-bottom: 10px;
        }

        .feature-card h4 {
            font-size: 13px;
            font-weight: 700;
            color: #f1f5f9;
            margin-bottom: 4px;
        }

        .feature-card p {
            font-size: 12px;
            color: #94a3b8;
            line-height: 1.45;
        }

        .hero-footer {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .hero-footer a {
            color: #94a3b8;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.15s;
        }

        .hero-footer a:hover {
            color: #fff;
        }

        /* Right Form Panel */
        .auth-main {
            flex: 0.95;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 24px;
            position: relative;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            background: var(--surface);
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 24px;
            padding: 40px 36px;
            box-shadow: 0 24px 60px -15px rgba(15, 23, 42, 0.12), 0 4px 16px -4px rgba(15, 23, 42, 0.04);
            animation: cardReveal 0.45s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes cardReveal {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .mobile-brand {
            display: none;
            text-align: center;
            margin-bottom: 24px;
        }

        .mobile-brand img {
            max-height: 42px;
            object-fit: contain;
        }

        .greeting-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 9999px;
            background: #eef2ff;
            color: #4f46e5;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .card-title {
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.02em;
            margin-bottom: 6px;
        }

        .card-subtitle {
            font-size: 14px;
            color: var(--text-muted);
            margin-bottom: 26px;
        }

        .alert-box {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .alert-box ul {
            margin: 0;
            padding-left: 16px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 7px;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            display: flex;
            pointer-events: none;
            transition: color 0.15s;
        }

        .form-input {
            width: 100%;
            height: 48px;
            padding: 0 44px 0 42px;
            border: 1.5px solid var(--border-light);
            border-radius: 12px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            color: #0f172a;
            background: #f8fafc;
            transition: all 0.18s ease;
            outline: none;
        }

        .form-input:focus {
            background: #ffffff;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        .input-wrap:focus-within .input-icon {
            color: var(--accent);
        }

        .form-input.is-invalid {
            border-color: #ef4444;
            background: #fffafa;
        }

        .toggle-pw {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 6px;
            display: flex;
            border-radius: 8px;
            transition: color 0.15s, background 0.15s;
        }

        .toggle-pw:hover {
            color: #0f172a;
            background: #e2e8f0;
        }

        .invalid-text {
            display: block;
            margin-top: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #dc2626;
        }

        .caps-hint {
            display: none;
            margin-top: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #d97706;
        }

        .form-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 6px 0 24px;
            font-size: 13px;
        }

        .remember-wrap {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            color: #475569;
            font-weight: 500;
            user-select: none;
        }

        .remember-wrap input {
            width: 16px;
            height: 16px;
            accent-color: var(--accent);
            cursor: pointer;
        }

        .forgot-link {
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.15s;
        }

        .forgot-link:hover {
            color: var(--accent-hover);
            text-decoration: underline;
        }

        .submit-btn {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: #ffffff;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 10px 24px -6px rgba(79, 70, 229, 0.45);
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 14px 28px -6px rgba(79, 70, 229, 0.55);
        }

        .submit-btn:active:not(:disabled) {
            transform: translateY(0);
        }

        .submit-btn:disabled {
            opacity: 0.78;
            cursor: wait;
        }

        .spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2.5px solid rgba(255, 255, 255, 0.35);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        .submit-btn.loading .spinner {
            display: inline-block;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .demo-card {
            margin-top: 22px;
            padding: 14px;
            border-radius: 14px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
        }

        .demo-card-title {
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            margin-bottom: 8px;
        }

        .demo-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .demo-input {
            flex: 1;
            min-width: 0;
            height: 34px;
            padding: 0 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 12px;
            background: #fff;
            color: #334155;
        }

        .demo-btn {
            height: 34px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid var(--accent);
            background: #eef2ff;
            color: var(--accent);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s;
        }

        .demo-btn:hover {
            background: var(--accent);
            color: #fff;
        }

        .card-bottom {
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
        }

        .card-bottom a {
            color: #334155;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .card-bottom a:hover {
            color: var(--accent);
        }

        @media (max-width: 960px) {
            .auth-hero {
                display: none;
            }
            .auth-main {
                flex: 1;
                background: radial-gradient(circle at top right, rgba(99, 102, 241, 0.12), transparent 50%), #f1f5f9;
            }
            .mobile-brand {
                display: block;
            }
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 30px 22px;
                border-radius: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-shell">
        <!-- Left Dynamic Showcase -->
        <aside class="auth-hero">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <div class="hero-top">
                <a href="{{ url('/') }}" class="hero-brand">
                    <img src="{{ $whiteLogoPath }}" alt="{{ $storeName }}">
                </a>
                <div class="status-pill">
                    <span class="status-dot"></span>
                    <span id="live-clock">System Online</span>
                </div>
            </div>

            <div class="hero-content">
                <div class="hero-eyebrow">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Command Center</span>
                </div>
                <h1 class="hero-title">Manage {{ $storeName }} with Precision &amp; Speed.</h1>
                <p class="hero-subtitle">
                    Monitor real-time orders, automate courier bookings, track server CAPI analytics, and manage vendors &amp; inventory from one unified admin workspace.
                </p>

                <div class="feature-grid">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        </div>
                        <h4>Smart Order Pipeline</h4>
                        <p>Instant fraud check, Steadfast/RedX/Pathao sync &amp; invoice printing.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        </div>
                        <h4>Live Store Analytics</h4>
                        <p>Real-time revenue, traffic sources, and conversion tracking.</p>
                    </div>
                </div>
            </div>

            <div class="hero-footer">
                <span>Protected by Encrypted Session &amp; Role Access</span>
                <a href="{{ url('/') }}">Visit Live Storefront &rarr;</a>
            </div>
        </aside>

        <!-- Right Login Form -->
        <main class="auth-main">
            <div class="login-card">
                <div class="mobile-brand">
                    <img src="{{ $darkLogoPath }}" alt="{{ $storeName }}">
                </div>

                <div class="greeting-chip" id="greeting-chip">
                    <span>Welcome Back</span>
                </div>

                <h2 class="card-title">Admin Sign In</h2>
                <p class="card-subtitle">Enter your credentials to access <strong>{{ $storeName }}</strong> dashboard.</p>

                @if(session('error'))
                    <div class="alert-box" role="alert">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <div>{{ session('error') }}</div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert-box" role="alert">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" id="admin-login-form">
                    @csrf

                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-wrap">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            </span>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="admin@example.com" class="form-input @error('email') is-invalid @enderror">
                        </div>
                        @error('email')
                            <span class="invalid-text" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-wrap">
                            <span class="input-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" class="form-input @error('password') is-invalid @enderror">
                            <button type="button" class="toggle-pw" id="toggle-pw-btn" aria-label="Toggle password visibility" title="Show/Hide Password">
                                <svg id="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg id="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                        <span class="caps-hint" id="caps-hint">Caps Lock is ON</span>
                        @error('password')
                            <span class="invalid-text" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-meta">
                        <label class="remember-wrap">
                            <input type="checkbox" name="remember" id="checkbox-signin" value="1" {{ old('remember') ? 'checked' : '' }}>
                            <span>Remember me</span>
                        </label>
                        <a href="{{ route('admin.password.request') }}" class="forgot-link">Forgot password?</a>
                    </div>

                    <button type="submit" class="submit-btn" id="submit-btn">
                        <span class="spinner"></span>
                        <span id="submit-label">Sign In to Dashboard</span>
                    </button>
                </form>

                @if(isset($demoMode) && $demoMode)
                <div class="demo-card">
                    <div class="demo-card-title">ডেমো একাউন্ট (Quick Fill)</div>
                    <div class="demo-row">
                        <input type="text" class="demo-input" id="demo-email" value="info@creativedesign.com.bd" readonly>
                        <input type="text" class="demo-input" id="demo-password" value="12345678" readonly style="max-width:95px;">
                        <button type="button" class="demo-btn" onclick="fillDemoCreds()">Use</button>
                    </div>
                </div>
                @endif

                <div class="card-bottom">
                    <span>&copy; {{ date('Y') }} {{ $storeName }}</span>
                    <a href="{{ url('/') }}">
                        <span>&larr; Back to Storefront</span>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script>
        (function () {
            // Dynamic greeting & live clock
            var hour = new Date().getHours();
            var greeting = hour < 12 ? 'Good Morning' : (hour < 17 ? 'Good Afternoon' : (hour < 21 ? 'Good Evening' : 'Good Night'));
            var chip = document.getElementById('greeting-chip');
            if (chip) {
                chip.textContent = greeting + ' • Admin Access';
            }

            function updateClock() {
                var el = document.getElementById('live-clock');
                if (!el) return;
                var now = new Date();
                el.textContent = 'System Online • ' + now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            }
            updateClock();
            setInterval(updateClock, 30000);

            // Password visibility toggle
            var pwInput = document.getElementById('password');
            var toggleBtn = document.getElementById('toggle-pw-btn');
            var eyeOpen = document.getElementById('eye-open');
            var eyeClosed = document.getElementById('eye-closed');
            if (toggleBtn && pwInput) {
                toggleBtn.addEventListener('click', function () {
                    var isHidden = pwInput.type === 'password';
                    pwInput.type = isHidden ? 'text' : 'password';
                    eyeOpen.style.display = isHidden ? 'none' : 'block';
                    eyeClosed.style.display = isHidden ? 'block' : 'none';
                });
            }

            // Caps Lock warning
            var capsHint = document.getElementById('caps-hint');
            if (pwInput && capsHint) {
                pwInput.addEventListener('keyup', function (e) {
                    capsHint.style.display = e.getModifierState && e.getModifierState('CapsLock') ? 'block' : 'none';
                });
            }

            // Loading state on submit
            var form = document.getElementById('admin-login-form');
            var submitBtn = document.getElementById('submit-btn');
            var submitLabel = document.getElementById('submit-label');
            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('loading');
                    if (submitLabel) submitLabel.textContent = 'Signing in...';
                });
            }
        })();

        @if(isset($demoMode) && $demoMode)
        function fillDemoCreds() {
            document.getElementById('email').value = document.getElementById('demo-email').value;
            document.getElementById('password').value = document.getElementById('demo-password').value;
            var btn = document.querySelector('.demo-btn');
            if (btn) {
                btn.textContent = 'Filled!';
                setTimeout(function () { btn.textContent = 'Use'; }, 1200);
            }
        }
        @endif
    </script>
</body>
</html>
