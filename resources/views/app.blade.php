<!DOCTYPE html>
{{-- SPA shell. lang/dir are set before paint from localStorage to avoid an
     LTR→RTL flash; the Vue i18n layer keeps them in sync afterwards. --}}
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#38783a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rihlat Al-Ilm · رحلة العلم</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <script>
        (function () {
            try {
                var l = localStorage.getItem('rihlat.locale');
                var staff = /^\/(teacher|admin)(\/|$)/.test(location.pathname);
                if (staff) l = 'en';
                if (l === 'en' || l === 'ar') {
                    document.documentElement.lang = l;
                    document.documentElement.dir = l === 'ar' ? 'rtl' : 'ltr';
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased">
    <div id="app"></div>
</body>
</html>
