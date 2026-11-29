<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive, noimageindex">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#1b1430">
    <title>For you ♥</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E💌%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;700&family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,500;0,9..144,600;1,9..144,300;1,9..144,400&display=swap">
    @if ($entry)
        @foreach ($entry['css'] ?? [] as $css)
            <link rel="stylesheet" href="{{ route('album.asset', ['file' => basename($css)]) }}">
        @endforeach
        <script type="module" src="{{ route('album.asset', ['file' => basename($entry['file'])]) }}"></script>
    @endif
    <script>window.__ALBUM__ = @json($boot);</script>
</head>
<body class="bg-[#fbf4ea]">
    <div id="album-app"></div>
    @unless ($entry)
        <p style="font-family: system-ui; padding: 2rem">The private app isn't built yet. Run <code>npm run build:album</code>.</p>
    @endunless
</body>
</html>
