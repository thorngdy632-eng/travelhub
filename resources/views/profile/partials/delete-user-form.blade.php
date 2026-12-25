<section>
    <h2 class="th-card-title text-danger"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>{{ __('Delete Account') }}</h2>
    <p class="th-help mt-2">{{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}</p>

    <button type="button" class="th-btn th-btn-danger" data-bs-toggle="modal" data-bs-target="#confirmUserDeletion">
        <i class="bi bi-trash" aria-hidden="true"></i>{{ __('Delete Account') }}
    </button>

    <div class="modal fade" id="confirmUserDeletion" tabindex="-1" aria-labelledby="confirmUserDeletionLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="post" action="{{ route('profile.destroy') }}" class="modal-content">
                @csrf
                @method('delete')

                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="confirmUserDeletionLabel">{{ __('Are you sure you want to delete your account?') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <p class="th-help mt-0">{{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}</p>
                    <label class="th-label" for="password">{{ __('Password') }}</label>
                    <input id="password" name="password" type="password" class="glass-input th-input @if ($errors->userDeletion->has('password')) is-invalid @endif" placeholder="{{ __('Password') }}">
                    @if ($errors->userDeletion->has('password'))
                        <p class="th-error">{{ $errors->userDeletion->first('password') }}</p>
                    @endif
                </div>

                <div class="modal-footer">
                    <button type="button" class="th-btn th-btn-outline" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="th-btn th-btn-danger-solid">
                        <i class="bi bi-trash" aria-hidden="true"></i>{{ __('Delete Account') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

@if ($errors->userDeletion->isNotEmpty())
    @push('scripts')
        <script>
            new bootstrap.Modal(document.getElementById('confirmUserDeletion')).show();
        </script>
    @endpush
@endif
