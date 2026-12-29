@php
    $user = auth()->user();
    $unread = $user->getUnreadNotificationsCount();
    $term = $user->university_id ? app(\App\Services\Academic\AcademicCalendar::class)->currentTerm($user->university_id) : null;
    $profileRoute = match (true) { $user->isStudent() => 'student.profile', $user->isParent() => 'parent.profile', default => 'profile.edit' };
@endphp
<header class="topbar" aria-label="Application header">
    <div class="flex min-w-0 items-center gap-3">
        <button id="sidebarToggle" type="button" aria-label="Open navigation" class="btn-icon btn-ghost lg:hidden"><x-icon name="menu" /></button>
        <nav class="hidden min-w-0 items-center gap-2 text-sm text-ink-muted sm:flex" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}" class="hover:text-ink">Home</a>
            @isset($breadcrumbs)
                @foreach($breadcrumbs as $label => $url)
                    <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                    @if($url)<a href="{{ $url }}" class="truncate hover:text-ink">{{ $label }}</a>@else<span class="truncate font-medium text-ink">{{ $label }}</span>@endif
                @endforeach
            @endisset
        </nav>
    </div>

    <div class="flex items-center gap-1.5 sm:gap-3">
        @if($term)
            <span class="hidden items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1 text-xs font-medium text-ink-soft md:inline-flex" title="Current academic term">
                <span class="h-1.5 w-1.5 rounded-full {{ $term->registration_open ? 'bg-success-500' : 'bg-ink-muted' }}" aria-hidden="true"></span>
                {{ $term->name }} · {{ $term->session?->name }}
                @if($term->registration_open)<span class="sr-only">(registration open)</span>@endif
            </span>
        @endif
        <span class="role-badge hidden xl:inline-flex">{{ $user->role?->name ?? 'Member' }}</span>
        <a href="{{ route('notifications.index') }}" class="btn-icon btn-ghost relative" aria-label="Notifications{{ $unread ? ', ' . $unread . ' unread' : '' }}">
            <x-icon name="bell" />
            @if($unread > 0)<span class="absolute right-1.5 top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent-500 px-1 text-[10px] font-bold text-white" aria-hidden="true">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
        </a>
        <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
            <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="menu" class="flex items-center gap-2 rounded-full p-0.5 hover:bg-ink/5" aria-label="Account menu">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-700 text-xs font-semibold text-white">{{ $user->getInitials() }}</span>
            </button>
            <div x-cloak x-show="open" @click.outside="open = false" x-transition.origin.top.right class="absolute right-0 mt-2 w-56 overflow-hidden rounded-md border border-line bg-white py-1 shadow-[0_18px_40px_-18px_rgba(20,32,28,.35)]" role="menu">
                <div class="border-b border-line px-4 py-3"><p class="truncate text-sm font-semibold">{{ $user->name }}</p><p class="truncate text-xs text-ink-muted">{{ $user->email }}</p></div>
                <a href="{{ route($profileRoute) }}" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-paper" role="menuitem"><x-icon name="user-round" class="h-4 w-4" /> Profile</a>
                <a href="{{ route('notifications.preferences') }}" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-paper" role="menuitem"><x-icon name="sliders-horizontal" class="h-4 w-4" /> Notification preferences</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-danger-700 hover:bg-danger-50" role="menuitem"><x-icon name="log-out" class="h-4 w-4" /> Sign out</button></form>
            </div>
        </div>
    </div>
</header>
