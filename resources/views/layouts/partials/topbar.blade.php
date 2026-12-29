<header class="fixed top-0 right-0 left-0 lg:left-[17.5rem] z-30 h-[4.5rem] bg-white border-b border-slate-200 flex items-center justify-between px-5 sm:px-8" aria-label="Application header">
    <div class="flex items-center gap-4">
        <!-- Mobile sidebar toggle -->
        <button id="sidebarToggle" aria-label="Open navigation" class="lg:hidden p-2 rounded-lg text-secondary-500 hover:text-secondary-700 hover:bg-secondary-100 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        <!-- Breadcrumbs -->
        <nav class="hidden sm:flex items-center gap-2 text-sm text-secondary-500">
            <a href="{{ route('dashboard') }}" class="hover:text-primary-600 transition-colors">Home</a>
            @if(isset($breadcrumbs))
                @foreach($breadcrumbs as $label => $url)
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                    @if($url)
                        <a href="{{ $url }}" class="hover:text-primary-600 transition-colors">{{ $label }}</a>
                    @else
                        <span class="text-secondary-800 font-medium">{{ $label }}</span>
                    @endif
                @endforeach
            @endif
        </nav>
    </div>

    <div class="flex items-center gap-2 sm:gap-3">
        <div class="hidden xl:flex items-center gap-2 mr-2"><span class="role-badge">{{ auth()->user()->role?->name ?? 'Member' }}</span></div>


        <!-- Notifications -->
        <div class="relative" x-data="{ open: false }">
            <button aria-label="Open notifications" @click="open = !open" class="relative p-2 rounded-lg text-secondary-400 hover:text-secondary-600 hover:bg-secondary-100 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                @php $notifCount = auth()->user()->getUnreadNotificationsCount(); @endphp
                @if($notifCount > 0)
                    <span class="absolute top-1.5 right-1.5 w-4 h-4 bg-danger-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">{{ min($notifCount, 9) }}</span>
                @endif
            </button>
            <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-elevated border border-secondary-200 z-50 overflow-hidden">
                <div class="px-4 py-3 border-b border-secondary-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-secondary-800">Notifications</h3>
                    @php
                        $notificationRoute = auth()->user()->isStudent()
                            ? route('student.notifications')
                            : (auth()->user()->isParent() ? route('parent.notifications') : null);
                    @endphp
                    @if($notificationRoute)
                        <a href="{{ $notificationRoute }}" class="text-xs text-primary-600 hover:text-primary-700">View all</a>
                    @endif
                </div>
                <div class="max-h-64 overflow-y-auto">
                    @forelse(auth()->user()->notifications()->recent(5)->get() as $notification)
                        @if($notification->action_url && auth()->user()->isStudent())<a href="{{ route('student.notifications.open', $notification) }}" class="block px-4 py-3 border-b border-secondary-50 hover:bg-secondary-50 transition-colors {{ !$notification->is_read ? 'bg-primary-50/30' : '' }}">@else<div class="px-4 py-3 border-b border-secondary-50 hover:bg-secondary-50 transition-colors {{ !$notification->is_read ? 'bg-primary-50/30' : '' }}">@endif
                            <p class="text-sm font-medium text-secondary-800">{{ $notification->title }}</p><p class="text-xs text-secondary-500 mt-0.5">{{ $notification->getExcerpt(60) }}</p><p class="text-[10px] text-secondary-400 mt-1">{{ $notification->getTimeAgo() }} @if(!$notification->is_read) · Unread @else · Read @endif</p>
                        @if($notification->action_url && auth()->user()->isStudent())</a>@else</div>@endif
                    @empty
                        <div class="px-4 py-6 text-center text-sm text-secondary-400">No notifications yet</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Mobile user menu -->
        <div class="lg:hidden relative" x-data="{ open: false }">
            <button aria-label="Open account menu" @click="open = !open" class="flex items-center gap-2 p-1 rounded-lg hover:bg-secondary-100 transition-colors">
                <img src="{{ auth()->user()->getAvatarUrl() }}" alt="{{ auth()->user()->name }}" class="w-8 h-8 rounded-full object-cover">
            </button>
            <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-elevated border border-secondary-200 py-2 z-50">
                <div class="px-4 py-2 border-b border-secondary-100">
                    <p class="text-sm font-medium text-secondary-800">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-secondary-500">{{ auth()->user()->email }}</p>
                </div>
                @php
                    $profileRoute = match(true) {
                        auth()->user()->isStudent() => 'student.profile',
                        auth()->user()->isParent() => 'parent.profile',
                        default => 'profile.edit',
                    };
                @endphp
                @if($profileRoute)
                    <a href="{{ route($profileRoute) }}" class="block px-4 py-2 text-sm text-secondary-700 hover:bg-secondary-50">Profile</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-danger-600 hover:bg-danger-50">Sign out</button>
                </form>
            </div>
        </div>
    </div>
</header>
