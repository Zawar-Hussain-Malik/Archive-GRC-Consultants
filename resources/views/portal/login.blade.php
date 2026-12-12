<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client sign in | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/portal.css') }}?v={{ filemtime(public_path('assets/portal.css')) }}">
</head>
<body class="login-body">
    <main class="portal-login">
        <section class="portal-login__brand">
            <div class="portal-login__brand-lockup">
                <span>{{ data_get($siteContent, 'brand.mark') }}</span>
                <div>
                    <strong>{{ data_get($siteContent, 'brand.short_name') }}</strong>
                    <small>Client portal</small>
                </div>
            </div>
            <div class="portal-login__message">
                <p>Your engagement workspace</p>
                <h1>Track your compliance work in one clear place.</h1>
                <div>
                    <span>View engagement progress</span>
                    <span>Review service history</span>
                    <span>Send new requests</span>
                </div>
            </div>
        </section>

        <section class="portal-login__form-wrap">
            <form class="portal-login__form" method="POST" action="{{ route('portal.login.store') }}">
                @csrf
                <p class="portal-kicker">Client access</p>
                <h2>Sign in to your portal</h2>
                <span>Use the credentials provided by your consultant.</span>

                @error('email')
                    <p class="portal-login__error">{{ $message }}</p>
                @enderror

                <label>
                    <span>Email address</span>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus>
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
