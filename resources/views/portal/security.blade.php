@extends(auth('client')->user()->role==='auditor'?'layouts.auditor':'layouts.portal')

@section('title', 'Portal security')

@section('content')
    <div class="portal-page portal-security-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Account security</p>
                <h1>Change your portal password</h1>
                <p>Use a unique password that you do not use for another service.</p>
            </div>
            <a class="portal-secondary-button" href="{{ route('portal.dashboard') }}">Back to dashboard</a>
        </div>

        <div class="client-profile-grid">
            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>Set a private password</h2><p>Your new password is stored securely and cannot be viewed by Achieve GRC Consultants.</p></div></div>
                <form class="portal-form" method="POST" action="{{ route('portal.security.password') }}">
                    @csrf
                    @method('PATCH')
                    <label><span>Current password</span><input type="password" name="current_password" autocomplete="current-password" required></label>
                    <div class="portal-form-grid">
                        <label><span>New password</span><input type="password" name="password" autocomplete="new-password" required minlength="12"><small>At least 12 characters with uppercase, lowercase, a number and a symbol.</small></label>
                        <label><span>Confirm new password</span><input type="password" name="password_confirmation" autocomplete="new-password" required minlength="12"></label>
                    </div>
                    <div class="portal-form-actions"><button class="portal-primary-button" type="submit">Update password</button></div>
                </form>
            </section>

            <aside class="portal-panel client-attention-card">
                <div class="portal-panel__heading"><div><h2>Your portal access</h2><p>Details associated with this account.</p></div></div>
                <div class="client-attention-list">
                    <article><span>Organisation</span><strong>{{ $clientUser->client->company }}</strong></article>
                    <article><span>Username</span><strong>{{ $clientUser->email }}</strong></article>
                    <article><span>Access role</span><strong>{{ $clientUser->roleLabel() }}</strong></article>
                    <article><span>Last sign-in</span><strong>{{ $clientUser->last_login_at?->format('d M Y, H:i') ?: 'Not recorded' }}</strong></article>
                </div>
            </aside>
        </div>
    </div>
@endsection
