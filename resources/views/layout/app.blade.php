{{--
  Public site layout — used by: home, packages, pricing, contact, about

  Sections available to child views:
    @section('title')         — <title> tag
    @section('meta_title')    — OG/Twitter title
    @section('content')       — page body
    @push('scripts')          — inline JS appended before </body>
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'VeriBridge Oversight Services')</title>

    {{-- SEO / OG / Twitter meta --}}
    {{-- ... --}}

    {{-- Google Fonts: Cormorant (display), Outfit (body) --}}
    {{-- ... --}}

    {{-- Site-wide CSS design system (custom properties, no Tailwind) --}}
    @vite(['resources/css/app.css'])

    @stack('meta')
</head>
<body>

    {{-- Navigation --}}
    @include('layout.nav')

    {{-- Page content --}}
    @yield('content')

    {{-- Footer --}}
    @include('layout.footer')

    @vite(['resources/js/app.js'])
    @stack('scripts')
</body>
</html>
