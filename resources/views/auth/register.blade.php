<x-guest-layout>
    <div class="th-form-head">
        <span class="th-form-badge"><i class="bi bi-person-plus" aria-hidden="true"></i>{{ __('Register') }}</span>
        <h1 class="th-form-title">{{ __('Create Account') }}</h1>
        <p class="th-form-sub">{{ __('Join TravelHub Cambodia') }}</p>
    </div>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="th-field">
            <label class="th-label" for="name">{{ __('Name') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-person" aria-hidden="true"></i>
                <input id="name" class="glass-input th-input @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
            </div>
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div class="th-field">
            <label class="th-label" for="email">{{ __('Email') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-envelope" aria-hidden="true"></i>
                <input id="email" class="glass-input th-input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div class="th-form-grid">
            <div class="th-field">
                <label class="th-label" for="password">{{ __('Password') }}</label>
                <div class="th-input-icon">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input id="password" class="glass-input th-input @error('password') is-invalid @enderror" type="password" name="password" required autocomplete="new-password">
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div class="th-field">
                <label class="th-label" for="password_confirmation">{{ __('Confirm Password') }}</label>
                <div class="th-input-icon">
                    <i class="bi bi-shield-check" aria-hidden="true"></i>
                    <input id="password_confirmation" class="glass-input th-input" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>
            </div>
        </div>
        <div class="th-field">
            <label class="th-label" for="role">{{ __('I am a') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-person-badge" aria-hidden="true"></i>
                <select id="role" name="role" class="glass-input th-input @error('role') is-invalid @enderror" aria-label="{{ __('I am a') }}" required>
                    @foreach (\App\Models\User::REGISTERABLE_ROLES as $roleValue)
                        <option value="{{ $roleValue }}" @selected(old('role', \App\Models\User::ROLE_TRAVELER) === $roleValue)>{{ \App\Models\User::ROLE_LABELS[$roleValue] ? __(\App\Models\User::ROLE_LABELS[$roleValue]) : ucfirst($roleValue) }}</option>
                    @endforeach
                </select>
            </div>
            <p class="th-help">{{ __('Travelers explore places and message local people. Local people share places and guides for travelers.') }}</p>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </div>
        <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-lg th-btn-block">
            <i class="bi bi-person-plus" aria-hidden="true"></i>{{ __('Register') }}
        </button>
    </form>
    <p class="th-form-foot">{{ __('Already registered?') }} <a class="th-link" href="{{ route('login') }}">{{ __('Log in') }}</a></p>
</x-guest-layout>
