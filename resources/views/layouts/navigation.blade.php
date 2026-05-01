<nav x-data="{ open: false }" class="bg-white border-b border-gray-200">

    @php($currentUser = auth()->user())

    <div class="w-full px-6">
        <div class="flex items-center justify-between h-16">

            <!-- LEFT: Brand + Links -->
            <div class="flex items-center gap-10">

                <!-- Brand -->
                <a href="{{ route('dashboard') }}" class="text-xl font-bold text-orange-500">
                    {{ config('app.name', 'Shop') }}
                </a>

                <!-- Navigation Links -->
                <div class="hidden lg:flex items-center gap-6 text-sm font-medium text-gray-700">

                    <x-nav-link :href="route('home')" :active="request()->routeIs('home')">
                        {{ __('Home') }}
                    </x-nav-link>

                    @guest
                        <x-nav-link :href="route('products.index')" :active="request()->routeIs('products.*')">
                            {{ __('Shop') }}
                        </x-nav-link>
                    @endguest

                    @auth
                        @if ($currentUser?->isCustomer())
                            <x-nav-link :href="route('products.index')" :active="request()->routeIs('products.*')">
                                {{ __('Shop') }}
                            </x-nav-link>

                            <x-nav-link :href="route('orders.index')" :active="request()->routeIs('orders.*')">
                                {{ __('Orders') }}
                            </x-nav-link>
                        @endif
                    @endauth

                </div>
            </div>

            <!-- RIGHT: Actions -->
            <div class="hidden sm:flex items-center gap-4">

                @auth

                    <x-dropdown align="right" width="80">
                        <x-slot name="trigger">
                            <button type="button" class="relative inline-flex h-11 w-11 items-center justify-center rounded-full border border-gray-300 text-slate-700 transition hover:bg-gray-100">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022 23.848 23.848 0 0 0 5.454 1.31m5.715 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                                </svg>
                                @if (($navUnreadNotificationCount ?? 0) > 0)
                                    <span class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-orange-500 px-1.5 text-[11px] font-semibold text-white">
                                        {{ $navUnreadNotificationCount > 9 ? '9+' : $navUnreadNotificationCount }}
                                    </span>
                                @endif
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <div class="w-80">
                                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">Notifications</p>
                                        <p class="text-xs text-slate-500">{{ $navUnreadNotificationCount ?? 0 }} unread</p>
                                    </div>

                                    @if (($navUnreadNotificationCount ?? 0) > 0)
                                        <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                                            @csrf
                                            <button type="submit" class="text-xs font-semibold text-orange-600 hover:text-orange-700">
                                                Mark all
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <div class="max-h-96 overflow-y-auto">
                                    @forelse (($navNotifications ?? collect()) as $notification)
                                        <div class="border-b border-slate-100 px-4 py-3 {{ $notification->is_read ? 'bg-white' : 'bg-orange-50/70' }}">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-semibold text-slate-900">
                                                        {{ $notification->title ?: 'Notification' }}
                                                    </p>
                                                    <p class="mt-1 text-sm leading-5 text-slate-600">
                                                        {{ $notification->message }}
                                                    </p>
                                                    <p class="mt-2 text-[11px] uppercase tracking-[0.2em] text-slate-400">
                                                        {{ $notification->created_at->diffForHumans() }}
                                                    </p>
                                                </div>

                                                @unless ($notification->is_read)
                                                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                                        @csrf
                                                        <button type="submit" class="text-xs font-semibold text-orange-600 hover:text-orange-700">
                                                            Read
                                                        </button>
                                                    </form>
                                                @endunless
                                            </div>
                                        </div>
                                    @empty
                                        <div class="px-4 py-6 text-center text-sm text-slate-500">
                                            No notifications yet.
                                        </div>
                                    @endforelse
                                </div>

                                <div class="border-t border-slate-200 px-4 py-3">
                                    <a href="{{ route('notifications.index') }}" class="block text-center text-sm font-semibold text-slate-700 hover:text-orange-600">
                                        View all notifications
                                    </a>
                                </div>
                            </div>
                        </x-slot>
                    </x-dropdown>

                    @if ($currentUser?->isCustomer())
                        <!-- Cart -->
                        <a href="{{ route('cart.index') }}"
                           class="flex items-center gap-2 px-4 py-2 text-sm font-medium border border-gray-300 rounded-md hover:bg-gray-100 transition">
                            🛒 Cart
                        </a>
                    @endif

                    <!-- User Dropdown -->
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="flex items-center gap-2 px-3 py-2 text-sm border border-gray-300 rounded-md hover:bg-gray-100 transition">
                                {{ Auth::user()->name }}
                                <svg class="h-4 w-4 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Profile') }}
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>

                @else

                    <a href="{{ route('login') }}"
                       class="text-sm font-medium text-gray-700 hover:text-orange-500">
                        Sign In
                    </a>

                    <a href="{{ route('register') }}"
                       class="bg-orange-500 text-white px-4 py-2 text-sm font-medium rounded-md hover:bg-orange-600 transition">
                        Register
                    </a>

                @endauth

            </div>

            <!-- Mobile Button -->
            <div class="flex sm:hidden">
                <button @click="open = ! open" class="p-2 text-gray-600">
                    ☰
                </button>
            </div>

        </div>
    </div>

    <!-- Mobile Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t border-gray-200 bg-white">
        <div class="px-4 py-3 space-y-2">

            <x-responsive-nav-link :href="route('home')">
                {{ __('Home') }}
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('products.index')">
                {{ __('Shop') }}
            </x-responsive-nav-link>

            @auth
                <x-responsive-nav-link :href="route('notifications.index')">
                    {{ __('Notifications') }}
                </x-responsive-nav-link>

                @if ($currentUser?->isCustomer())
                    <x-responsive-nav-link :href="route('cart.index')">
                        {{ __('Cart') }}
                    </x-responsive-nav-link>

                    <x-responsive-nav-link :href="route('orders.index')">
                        {{ __('Orders') }}
                    </x-responsive-nav-link>
                @endif
            @endauth

        </div>
    </div>

</nav>
