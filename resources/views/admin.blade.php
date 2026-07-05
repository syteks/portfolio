<html lang="en" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="robots" content="noindex, nofollow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Portfolio Admin</title>
        <link rel="icon" href="/images/favicon.svg" type="image/svg+xml">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:ital,wght@0,400;0,500;0,700;1,400&display=swap" rel="stylesheet">
        @vite('resources/css/app.css')
    </head>
    <body class="min-h-dvh bg-[#16161e] text-[#c0caf5]">
        <div id="admin-app"></div>
        @vite('resources/js/admin.js')
    </body>
</html>
