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
                <x-responsive-nav-link :href="route('cart.index')">
                    {{ __('Cart') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('orders.index')">
                    {{ __('Orders') }}
                </x-responsive-nav-link>
            @endauth

        </div>
    </div>

</nav>