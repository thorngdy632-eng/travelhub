@extends('layouts.travel')
@section('content')
<div class="th-page-head">
    <div>
        <span class="th-eyebrow"><i class="bi bi-people" aria-hidden="true"></i>{{ __('Admin panel') }}</span>
        <h1 class="th-page-title">{{ __('Users') }}</h1>
    </div>
</div>

<div class="glass-card th-card th-users-card">
    <div class="table-responsive">
        <table class="table th-table align-middle">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Role') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>
                            <a class="th-user-cell th-user-link" href="{{ route('admin.users.show', $u) }}">
                                <span class="th-user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                                <strong>{{ $u->name }}</strong>
                            </a>
                        </td>
                        <td>{{ $u->email }}</td>
                        <td>
                            <span class="glass-pill th-badge {{ $u->role === 'admin' ? '' : 'th-badge-success' }}">{{ $u->roleLabel() }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('admin.users.show', $u) }}">
                                <i class="bi bi-person" aria-hidden="true"></i>{{ __('Profile') }}
                            </a>
                            <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('admin.users.reset-password.form', $u) }}">
                                <i class="bi bi-key" aria-hidden="true"></i>{{ __('Reset Password') }}
                            </a>
                            @if (! $u->hasVerifiedEmail())
                                <form class="d-inline" method="POST" action="{{ route('admin.users.verify-email', $u) }}">
                                    @csrf
                                    <button type="submit" class="th-btn th-btn-sm th-btn-outline">
                                        <i class="bi bi-envelope-check" aria-hidden="true"></i>{{ __('Verify email') }}
                                    </button>
                                </form>
                            @endif
                            @can('update', $u)
                                <form class="d-inline-flex align-items-center gap-1" method="POST" action="{{ route('admin.users.update', $u) }}">
                                    @csrf
                                    @method('PUT')
                                    <select name="role" class="glass-input th-input th-input-sm" style="width:auto;min-height:34px;padding:6px 30px 6px 9px;font-size:0.78rem" aria-label="{{ __('Role') }}">
                                        @foreach (\App\Models\User::roleOptions() as $value => $label)
                                            <option value="{{ $value }}" @selected($u->role === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="th-btn th-btn-sm th-btn-outline">
                                        <i class="bi bi-person-gear" aria-hidden="true"></i>{{ __('Update') }}
                                    </button>
                                </form>
                                <form class="d-inline" method="POST" action="{{ route('admin.users.destroy', $u) }}" data-confirm="{{ __('Delete this user?') }}" onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="th-btn th-btn-sm th-btn-danger">
                                        <i class="bi bi-trash" aria-hidden="true"></i>{{ __('Delete') }}
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="th-empty">
                                <i class="bi bi-people" aria-hidden="true"></i>
                                <p>{{ __('No users found.') }}</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
@endsection
