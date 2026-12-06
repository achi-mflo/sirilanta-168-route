<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="0;url={{ $redirectUrl }}">
    <title>Returning to checkout...</title>
    <style>
        body {
            font-family: system-ui, -apple-system, Segoe UI, sans-serif;
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            margin: 0;
            background: #f8f9fa;
            color: #495057;
        }
        .box { text-align: center; padding: 1.5rem; }
        a { color: #0d6efd; }
    </style>
</head>
<body>
    <div class="box">
        <p>Returning to your booking...</p>
        <p><a href="{{ $redirectUrl }}">Click here if you are not redirected</a></p>
    </div>
    <script>
        window.location.replace(@json($redirectUrl));
    </script>
</body>
</html>
