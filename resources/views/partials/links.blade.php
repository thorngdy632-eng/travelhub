<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center">
    @foreach (['weather' => 'Weather', 'currency' => 'Currency', 'fuel.index' => 'Fuel', 'places.index' => 'Explore', 'chat.index' => 'Chat', '2fa.show' => 'Security'] as $route => $label)
        @if (Route::has($route)) <a href="{{ route($route) }}" style="color:inherit">{{ __($label) }}</a> @endif
    @endforeach
    @can('viewAny', \App\Models\User::class) <a href="{{ route('admin.users.index') }}" style="color:inherit">{{ __('Users') }}</a> @endcan
</div>
