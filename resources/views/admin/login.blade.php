<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/portal.css') }}?v={{ filemtime(public_path('assets/portal.css')) }}">
</head>
<body class="login-body">
    <main class="portal-login">
        <section class="portal-login__brand">
            <div class="portal-login__brand-lockup">
                <span>{{ data_get($siteContent, 'brand.mark') }}</span>
                <div>
                    <strong>{{ data_get($siteContent, 'brand.short_name') }}</strong>
                    <small>Operations portal</small>
                </div>
            </div>
            <div class="portal-login__message">
                <p>One organised place for every client conversation.</p>
                <h1>From first enquiry to successful certification.</h1>
                <div>
                    <span>Track incoming requests</span>
                    <span>Manage client records</span>
                    <span>Edit website pages</span>
                </div>
            </div>
        </section>

        <section class="portal-login__form-wrap">
            <form class="portal-login__form" method="POST" action="{{ route('login.store') }}">
                @csrf
                <p class="portal-kicker">Welcome back</p>
                <h2>Sign in to your workspace</h2>
                <span>Use your staff account to continue.</span>

                @error('email')
                    <p class="portal-login__error">{{ $message }}</p>
                @enderror

                <label>
                    <span>Email address</span>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="you@yourcompany.com" required autofocus>
                </label>
                <label>
                    <span>Password</span>
                    <input type="password" name="password" placeholder="Enter your password" required minlength="8">
                </label>
                <label class="portal-checkbox">
                    <input type="checkbox" name="remember" value="1">
                    <span>Keep me signed in</span>
                </label>
                <button class="portal-primary-button portal-login__submit" type="submit">Sign in</button>
            </form>
        </section>
    </main>
</body>
</html>
