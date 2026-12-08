<!doctype html>
<html lang="{$locale}">
<head>
    <meta charset="utf-8">
    <title>{$serverName}</title>
</head>
<body style="font-family: sans-serif; font-size: 15px; font-weight: 400;">
    <main style="max-width: 600px; margin: 50px auto; padding: 24px; border-radius: 6px; background: #fff; box-shadow: 0 0 3px rgba(60, 72, 88, .15);">
        <h1 style="margin: -24px -24px 30px; padding: 16px; background: #2f55d4; color: #fff; font-size: 24px; text-align: center;">{$serverName}</h1>
        <p>{lang('greeting', 'email')} {$username}</p>
        <p style="white-space: pre-line;">{$message}</p>
        {if $hasAction}<p><a href="{$actionUrl}">{$actionLabel}</a></p>{/if}
        <p>{$serverName}<br>{lang('supportTeam', 'email')}</p>
        <footer style="margin: 32px -24px -24px; padding: 16px; background: #f8f9fc; text-align: center;">© {$serverName}</footer>
    </main>
</body>
</html>
