<html class="smooth-scroll">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Sergiu Grigore Turcanu — Senior Backend Developer. APIs, microservices and systems built to scale.">
        <link rel="icon" href="/images/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/images/favicon.png" type="image/png" sizes="64x64">
        <title>Sergiu Grigore Turcanu — Senior Backend Developer</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:ital,wght@0,400;0,500;0,700;1,400&display=swap" rel="stylesheet">
        @vite('resources/css/app.css')
    </head>
    <body id="app">
        <script>
            window.__PORTFOLIO_CONTENT__ = @json($content);
        </script>
        @vite('resources/js/app.js')
    </body>
</html>
