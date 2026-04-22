<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased bg-white text-gray-800">
    <div class="min-h-screen flex flex-col">

        <!-- Top Promo Bar -->
        <div class="bg-orange-500 text-white text-sm text-center py-2">
            🚚 Free Shipping on Orders Over ₹999 | Easy Returns
        </div>

        <!-- Navigation -->
        <div class="bg-white border-b border-gray-200 shadow-sm">
            <div class="w-full px-6">
                @include('layouts.navigation')
            </div>
        </div>

        <!-- Hero / Page Heading -->
        @isset($header)
            <header class="w-full bg-gradient-to-r from-orange-400 to-pink-500">
                <div class="w-full px-6 py-12 text-center">
                    <h1 class="text-4xl font-bold text-white tracking-wide">
                        {{ $header }}
                    </h1>
                    <p class="text-white/90 mt-2 text-lg">
                        Discover the best products at unbeatable prices
                    </p>
                </div>
            </header>
        @endisset

        <!-- Main Content -->
        <main class="flex-1 w-full">

            <!-- Alerts -->
            <div class="w-full px-6 pt-6">
                @php($globalStatus = session('status'))

                @if ($globalStatus && ! in_array($globalStatus, ['profile-updated', 'password-updated', 'verification-link-sent'], true))
                    <div class="mb-4 w-full rounded-md bg-green-100 border border-green-400 px-4 py-3 text-green-800">
                        {{ $globalStatus }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 w-full rounded-md bg-red-100 border border-red-400 px-4 py-3 text-red-800">
                        <ul class="space-y-1 list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Content Area -->
            <div class="w-full px-6 py-8">
                {{ $slot }}
            </div>

        </main>
{{-- 
        <!-- Footer -->
        <footer class="bg-gray-900 text-gray-300 mt-10">
            <div class="w-full px-6 py-10 grid grid-cols-1 md:grid-cols-4 gap-8">

                <div>
                    <h3 class="text-white font-semibold mb-3">Shop</h3>
                    <ul class="space-y-2 text-sm">
                        <li>All Products</li>
                        <li>New Arrivals</li>
                        <li>Best Sellers</li>
                        <li>Deals</li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-white font-semibold mb-3">Support</h3>
                    <ul class="space-y-2 text-sm">
                        <li>Contact Us</li>
                        <li>FAQs</li>
                        <li>Shipping</li>
                        <li>Returns</li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-white font-semibold mb-3">Company</h3>
                    <ul class="space-y-2 text-sm">
                        <li>About</li>
                        <li>Careers</li>
                        <li>Privacy Policy</li>
                        <li>Terms</li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-white font-semibold mb-3">Newsletter</h3>
                    <p class="text-sm mb-3">Get updates on offers and new products</p>
                    <input type="email" placeholder="Your email"
                        class="w-full px-3 py-2 rounded-md text-gray-800 focus:outline-none">
                </div>

            </div>

            <div class="border-t border-gray-700 text-center text-sm py-4">
                © {{ date('Y') }} {{ config('app.name', 'Laravel') }}. All rights reserved.
            </div>
        </footer> --}}

    </div>
</body>
</html>