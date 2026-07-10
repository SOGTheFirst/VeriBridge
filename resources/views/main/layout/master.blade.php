{{--
  Authenticated user portal layout.

  Extended by all pages under /user/* via:
    @extends('main.layout.master')
    @section('master') ... @endsection

  Includes:
    - Sidebar with plan-aware nav items (hidden if feature not in plan permissions)
    - Header with breadcrumb and project title
    - Notification drawer (toggled via JS, hidden by default)
    - Mobile-responsive sidebar overlay

  Variables injected by Guard middleware (available in every portal view):
    $project      — active Project model (null for new users)
    $pt           — page title string for header breadcrumb
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pt ?? 'Dashboard' }} — VeriBridge</title>
    @vite(['resources/css/portal.css'])
    @stack('head')
</head>
<body class="portal-body">

    {{-- Sidebar: nav items shown/hidden based on $user->planHasFeature('key') --}}
    @include('main.layout.sidebar')

    <div class="main-wrapper">
        {{-- Header: breadcrumb, search, notification bell, avatar --}}
        @include('main.layout.header')

        {{-- Notification drawer (hidden by default — d-none) --}}
        @include('main.layout.notification')

        {{-- Page body --}}
        <main class="main-content">
            @yield('master')
        </main>
    </div>

    @vite(['resources/js/portal.js'])
    @stack('scripts')
</body>
</html>
