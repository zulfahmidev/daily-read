<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

        <title inertia>{{ config('app.name', 'Daily Read') }}</title>

        <meta name="description" content="Your daily reading, written by Claude.">
        <meta name="theme-color" content="#FAF9F7" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#0F0E0D" media="(prefers-color-scheme: dark)">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Daily Read">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">

        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon-32.png" sizes="32x32" type="image/png">
        <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">

        {{-- Apply the saved theme before first paint to avoid a flash. --}}
        <script>
            (function () {
                try {
                    var a = localStorage.getItem('appearance') || 'system';
                    var dark = a === 'dark' || (a === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', dark);
                } catch (e) {}
            })();
        </script>

        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
