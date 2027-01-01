<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #0f172a; color: #fff; }
        main { max-width: 720px; margin: auto; padding: 48px 20px; }
        a { display: block; background: #2563eb; color: #fff; padding: 16px; border-radius: 12px;
            text-decoration: none; margin: 12px 0; text-align: center; }
    </style>
</head>
<body>
<main>
    <h1>{{ $title }}</h1>
    <p>Build your resume and portfolio with an AI agent.</p>

    @foreach ($links as $link)
        <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
    @endforeach
</main>
</body>
</html>
