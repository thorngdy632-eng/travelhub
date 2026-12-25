<section>
    <h2 class="th-card-title"><i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Update Password') }}</h2>
    <p class="th-help mt-2">{{ __('Ensure your account is using a long, random password to stay secure.') }}</p>

    <form method="post" action="{{ route('password.update') }}" class="mt-3">
        @csrf
        @method('put')

        <div class="th-field">
            <label class="th-label" for="update_password_current_password">{{ __('Current Password') }}</label>
            <input id="update_password_current_password" name="current_password" type="password" class="glass-input th-input @if ($errors->updatePassword->has('current_password')) is-invalid @endif" autocomplete="current-password">
            @if ($errors->updatePassword->has('current_password'))
                <p class="th-error">{{ $errors->updatePassword->first('current_password') }}</p>
            @endif
        </div>

        <div class="th-form-grid">
            <div class="th-field">
                <label class="th-label" for="update_password_password">{{ __('New Password') }}</label>
                <input id="update_password_password" name="password" type="password" class="glass-input th-input @if ($errors->updatePassword->has('password')) is-invalid @endif" autocomplete="new-password">
                @if ($errors->updatePassword->has('password'))
                    <p class="th-error">{{ $errors->updatePassword->first('password') }}</p>
                @endif
            </div>

            <div class="th-field">
                <label class="th-label" for="update_password_password_confirmation">{{ __('Confirm Password') }}</label>
                <input id="update_password_password_confirmation" name="password_confirmation" type="password" class="glass-input th-input @if ($errors->updatePassword->has('password_confirmation')) is-invalid @endif" autocomplete="new-password">
                @if ($errors->updatePassword->has('password_confirmation'))
                    <p class="th-error">{{ $errors->updatePassword->first('password_confirmation') }}</p>
                @endif
            </div>
        </div>

        <div class="th-btn-group align-items-center">
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary">
                <i class="bi bi-check-lg" aria-hidden="true"></i>{{ __('Save') }}
            </button>
            @if (session('status') === 'password-updated')
                <span class="glass-pill th-badge th-badge-success"><i class="bi bi-check2" aria-hidden="true"></i>{{ __('Saved.') }}</span>
            @endif
        </div>
    </form>
</section>
