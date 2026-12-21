@extends('layouts.travel')
@section('content')
<h1 class="h4 mb-3">{{ __('Users') }}</h1>
<div class="table-responsive">
    <table class="table bg-white align-middle">
        <thead>
            <tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($users as $u)
            <tr>
                <td>{{ $u->name }}</td>
                <td>{{ $u->email }}</td>
                <td>{{ __($u->role === 'admin' ? 'Admin' : 'Traveler') }}</td>
                <td class="text-end">
                    @can('update', $u)
                    <form class="d-inline" method="POST" action="{{ route('admin.users.update', $u) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="role" value="{{ $u->role === 'admin' ? 'traveler' : 'admin' }}">
                        <button class="btn btn-sm btn-outline-primary">{{ __('Make :role', ['role' => __($u->role === 'admin' ? 'Traveler' : 'Admin')]) }}</button>
                    </form>
                    <form class="d-inline" method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit='return confirm(@js(__('Delete this user?')))'>
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button>
                    </form>
                    @endcan
                </td>
            </tr>
            @empty
            <tr><td colspan="4">{{ __('No users found.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $users->links('pagination::bootstrap-5') }}
@endsection
