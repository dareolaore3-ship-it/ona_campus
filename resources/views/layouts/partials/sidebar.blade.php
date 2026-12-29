@php($navGroups = \App\Support\Navigation::for(auth()->user()))
<div id="sidebarOverlay" class="fixed inset-0 z-40 hidden bg-navy-950/60 lg:hidden" aria-hidden="true"></div>

<aside id="sidebar" class="sidebar -translate-x-full lg:translate-x-0" aria-label="Main navigation">
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 rounded-md">
            <x-application-logo class="h-8 w-8 shrink-0" />
            <span class="flex min-w-0 flex-col">
                <span class="truncate text-sm font-semibold leading-tight">{{ institution_name() }}</span>
                <span class="truncate text-[11px] leading-tight text-slate-400">{{ current_institution() ? current_institution()->typeLabel() : config('brand.tagline', 'Education platform') }}</span>
            </span>
        </a>
    </div>

    <nav class="scrollbar-thin flex-1 overflow-y-auto px-3 pb-6 pt-2">
        @foreach($navGroups as $group)
            @if($group['title'])<p class="sidebar-section-title">{{ $group['title'] }}</p>@endif
            <ul class="space-y-0.5" role="list">
                @foreach($group['items'] as $item)
                    @php($isActive = request()->routeIs($item['active']))
                    <li>
                        <a href="{{ route($item['route']) }}" class="sidebar-link {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" class="h-[18px] w-[18px] shrink-0" />
                            <span class="truncate">{{ $item['label'] }}</span>
                            @if($item['route'] === 'notifications.index' && ($unread = auth()->user()->getUnreadNotificationsCount()) > 0)
                                <span class="ml-auto rounded-full bg-accent-300 px-1.5 text-[10px] font-bold leading-4 text-navy-950">{{ $unread > 99 ? '99+' : $unread }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-3">
        <div class="flex items-center gap-3 rounded-md px-2 py-2">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-600 text-xs font-semibold">{{ auth()->user()->getInitials() }}</span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium">{{ auth()->user()->name }}</span>
                <span class="block truncate text-[11px] text-slate-400">{{ auth()->user()->role?->name ?? 'Member' }}</span>
            </span>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="rounded-md p-2 text-slate-300 hover:bg-white/10 hover:text-white" aria-label="Sign out" title="Sign out"><x-icon name="log-out" class="h-4 w-4" /></button>
            </form>
        </div>
    </div>
</aside>
