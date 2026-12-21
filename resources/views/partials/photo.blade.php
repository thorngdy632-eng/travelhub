<form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data" style="max-width:80rem;margin:0 auto 1.5rem;padding:1.5rem;background:#fff">
    @csrf
    @if (auth()->user()->avatar)
        <img src="{{ asset('storage/'.auth()->user()->avatar) }}" alt="Profile photo" style="width:80px;height:80px;border-radius:50%;object-fit:cover">
    @endif
    <input type="file" name="photo" accept="image/*" required>
    <button style="background:#0b4f8a;color:#fff;padding:6px 14px">Upload photo</button>
    @error('photo') <div style="color:#b00">{{ $message }}</div> @enderror
    <p><a href="{{ route('2fa.show') }}">Two-factor authentication settings</a></p>
</form>
