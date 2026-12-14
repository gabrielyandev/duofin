<!-- PWA & Mobile Meta Tags -->
<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#F4F5F7">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="DuoFin">
<meta name="application-name" content="DuoFin">
<meta name="msapplication-TileColor" content="#2563EB">

<!-- Favicon & Touch Icons -->
<link rel="icon" type="image/svg+xml" href="/icons/icon.svg">
<link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
<link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-touch-icon.png">

<!-- Cold-Launch Splash Gate (runs synchronously before first paint to prevent flash) -->
<script>
    (function () {
        try {
            if (!sessionStorage.getItem('duofin_launched')) {
                document.documentElement.dataset.appSplash = 'pending';
            }
        } catch (e) {}
    })();
</script>
