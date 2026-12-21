<form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data">
    @csrf
    <h2 class="h5"><i class="bi bi-camera me-1" aria-hidden="true"></i>{{ __('Profile photo') }}</h2>
    <div class="mt-3">
        @if (auth()->user()->avatar)
            <img src="{{ asset('storage/'.auth()->user()->avatar) }}" alt="{{ __('Profile photo') }}" class="rounded-circle d-block mb-2" style="width:80px;height:80px;object-fit:cover">
        @endif
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="file" name="photo" accept="image/*" class="form-control" style="max-width:18rem" aria-label="{{ __('Profile photo') }}" required>
            <button class="btn btn-primary"><i class="bi bi-upload me-1" aria-hidden="true"></i>{{ __('Upload photo') }}</button>
        </div>
        @error('photo') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>
    <p class="mt-3 mb-0"><a href="{{ route('2fa.show') }}"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>{{ __('Two-factor authentication settings') }}</a></p>
</form>
