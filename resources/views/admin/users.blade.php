@extends('layouts.travel')
@section('content')
<table class="table bg-white">
    <tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr>
    @foreach ($users as $u)
    <tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->role }}</td><td>
        @can('update', $u)
        <form class="d-inline" method="POST" action="{{ route('admin.users.update', $u) }}">@csrf @method('PUT')
            <input type="hidden" name="role" value="{{ $u->role === 'admin' ? 'traveler' : 'admin' }}">
            <button class="btn btn-sm btn-outline-primary">Make {{ $u->role === 'admin' ? 'traveler' : 'admin' }}</button></form>
        <form class="d-inline" method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Delete this user?')">@csrf @method('DELETE') <button class="btn btn-sm btn-outline-danger">Delete</button></form>
        @endcan
    </td></tr>
    @endforeach
</table>
{{ $users->links('pagination::bootstrap-5') }}
@endsection
