<form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data">
    @csrf
    <h2 class="th-card-title"><i class="bi bi-camera" aria-hidden="true"></i>{{ __('Profile photo') }}</h2>
    <div class="th-profile-photo mt-3">
        <div class="th-photo-preview">
            @if (auth()->user()->avatar)
                <img src="{{ asset('storage/'.auth()->user()->avatar) }}" alt="{{ __('Profile photo') }}">
            @else
                <span class="th-photo-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            @endif
        </div>
        <div class="th-photo-body">
            <label class="th-label" for="profile-photo">{{ __('Upload photo') }}</label>
            <div class="th-upload-row">
                <input id="profile-photo" type="file" name="photo" accept="image/*" class="glass-input th-input th-file" aria-label="{{ __('Profile photo') }}" required>
                <button type="submit" class="glass-btn-primary th-btn th-btn-primary"><i class="bi bi-upload" aria-hidden="true"></i>{{ __('Upload photo') }}</button>
            </div>
            @error('photo')
                <p class="th-error">{{ $message }}</p>
            @enderror
        </div>
    </div>
    <hr class="th-divider">
    <p class="mb-0">
        <a class="th-link" href="{{ route('2fa.show') }}">
            <i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Two-factor authentication settings') }}
        </a>
    </p>
</form>
