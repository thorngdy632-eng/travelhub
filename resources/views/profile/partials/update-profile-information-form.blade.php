<section>
    <h2 class="th-card-title"><i class="bi bi-person-vcard" aria-hidden="true"></i>{{ __('Profile Information') }}</h2>
    <p class="th-help mt-2">{{ __("Update your account's profile information and email address.") }}</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-3">
        @csrf
        @method('patch')

        <div class="th-form-grid">
            <div class="th-field">
                <label class="th-label" for="name">{{ __('Name') }}</label>
                <input id="name" name="name" type="text" class="glass-input th-input @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
                @error('name')
                    <p class="th-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="th-field">
                <label class="th-label" for="email">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" class="glass-input th-input @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required autocomplete="username">
                @error('email')
                    <p class="th-error">{{ $message }}</p>
                @enderror

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <div class="th-alert th-alert-warning small mt-2 mb-0">
                        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                        <div>
                            {{ __('Your email address is unverified.') }}
                            <button type="submit" form="send-verification" class="th-link border-0 bg-transparent p-0">{{ __('Click here to re-send the verification email.') }}</button>
                            @if (session('status') === 'verification-link-sent')
                                <div class="text-success fw-semibold mt-1">{{ __('A new verification link has been sent to your email address.') }}</div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="th-btn-group align-items-center">
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary">
                <i class="bi bi-check-lg" aria-hidden="true"></i>{{ __('Save') }}
            </button>
            @if (session('status') === 'profile-updated')
                <span class="glass-pill th-badge th-badge-success"><i class="bi bi-check2" aria-hidden="true"></i>{{ __('Saved.') }}</span>
            @endif
        </div>
    </form>
</section>
