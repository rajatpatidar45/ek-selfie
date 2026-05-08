@php
    $isGuestUser = Auth::user() && Auth::user()->role === \App\Utils\Constants::ROLE_GUEST;
@endphp

@if (!$isGuestUser)
<!-- need to remove -->
{{-- <li class="nav-item">
    <a href="{{ route('users.index') }}"
        class="nav-link {{ in_array(Route::currentRouteName(), ['users.index']) ? 'active' : '' }}">
        <i class="nav-icon  fas fa-user-friends"></i>
        <p>Users</p>
    </a>
</li> --}}
<li class="nav-item">
    <a href="{{ route('artists.index') }}"
        class="nav-link {{ strpos(Route::currentRouteName(), 'artist') !== false ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-friends"></i>
        <p>Persons</p>
    </a>
</li>
<li class="nav-item">
    <a href="{{ route('filters.index') }}"
        class="nav-link {{ in_array(Route::currentRouteName(), ['filters.index', 'filters.create', 'filters.view']) ? 'active' : '' }}">
        <i class="nav-icon fas fa-mask"></i>
        <p>Filters</p>
    </a>
</li>
<li class="nav-item">
    <a href="{{ route('admins.index') }}"
        class="nav-link {{ in_array(Route::currentRouteName(), ['admins.index']) ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-cog"></i>
        <p>Admins</p>
    </a>
</li>
<li class="nav-item">
    <a href="{{ route('app_settings') }}"
        class="nav-link {{ in_array(Route::currentRouteName(), ['app_settings']) ? 'active' : '' }}">
        <i class="nav-icon fas fa-gear"></i>
        <p>App Settings</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('teams.index') }}"
        class="nav-link {{ strpos(Route::currentRouteName(), 'team') !== false ? 'active' : '' }}">
        <i class="nav-icon fas fa-users"></i>
        <p>Teams</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('media.index') }}" class="nav-link {{ strpos(Route::currentRouteName(), 'media') !== false ? 'active' : '' }}">
        <i class="nav-icon fas fa-film"></i>
        <p>Media</p>
    </a>
</li>

<!-- <li class="nav-item">
    <a href="" class="nav-link {{ strpos(Route::currentRouteName(), 'videos') !== false ? 'active' : '' }}">
        <i class="nav-icon fas fa-video"></i>
        <p>Videos</p>
    </a>
</li> -->

<li class="nav-item">
    <a href="{{ route('background.index') }}" class="nav-link {{ strpos(Route::currentRouteName(), 'background') !== false ? 'active' : '' }}">
        <i class="nav-icon fas fa-images"></i>
        <p>Backgrounds</p>
    </a>
</li>
@endif
<li class="nav-item">
    <a href="{{ route('printer.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['printer.index', 'printer.users.index', 'printer.alerts.index']) ? 'active' : '' }}">
        <i class="nav-icon fas fa-print"></i>
        <p>Printer</p>
    </a>
</li>
@if (!$isGuestUser)
<li class="nav-item">
    <a href="{{ route('analytics.index') }}" class="nav-link {{ strpos(Route::currentRouteName(), 'analytics') !== false ? 'active' : '' }}">
        <i class="nav-icon fas fa-chart-bar"></i>
        <p>Analytics</p>
    </a>
</li>
<li class="nav-item">
    <a href="{{ route('activity-logs.index') }}" class="nav-link {{ strpos(Route::currentRouteName(), 'activity-logs') !== false ? 'active' : '' }}">
        <i class="nav-icon fas fa-history"></i>
        <p>Activity Logs</p>
    </a>
</li>

{{-- <li class="nav-item">
    <a href="{{ route('gallery') }}"
        class="nav-link {{ in_array(Route::currentRouteName(), ['gallery']) ? 'active' : '' }}">
        <i class="nav-icon fas fa-image"></i>
        <p>Gallery</p>
    </a>
</li>
<li class="nav-item">
    <a href="{{ route('zip') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['zip']) ? 'active' : '' }}">
        <i class="nav-icon fas fa-archive"></i>
        <p>Images Zip</p>
    </a>
</li> --}}

@if (config('app.admin_sidebar_redirect_url'))
<li class="nav-item mt-auto">
    <a href="{{ config('app.admin_sidebar_redirect_url') }}" target="_blanke" class="nav-link">
        <i class="nav-icon fas fa-link"></i>
        <p>Data</p>
    </a>
</li>
@endif
@endif
