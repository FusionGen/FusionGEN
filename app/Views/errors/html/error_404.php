<?php

$locale = service('request')->getLocale();
$title = (string) lang('Error.404Title');
$message = (string) lang('Error.404Long');

?>
<!DOCTYPE html>
<html lang="<?= esc($locale, 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($title) ?></title>

    <style {csp-style-nonce}>
        div.logo {
            height: 200px;
            width: 155px;
            display: inline-block;
            opacity: 0.08;
            position: absolute;
            top: 2rem;
            left: 50%;
            margin-left: -73px;
        }
        body {
            height: 100%;
            background: #fafafa;
            font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
            color: #777;
            font-weight: 300;
        }
        h1 {
            font-weight: lighter;
            letter-spacing: normal;
            font-size: 3rem;
            margin-top: 0;
            margin-bottom: 0;
            color: #222;
        }
        .wrap {
            max-width: 1024px;
            margin: 5rem auto;
            padding: 2rem;
            background: #fff;
            text-align: center;
            border: 1px solid #efefef;
            border-radius: 0.5rem;
            position: relative;
        }
        pre {
            white-space: normal;
            margin-top: 1.5rem;
        }
        code {
            background: #fafafa;
            border: 1px solid #efefef;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            display: block;
        }
        p {
            margin-top: 1.5rem;
        }
        .footer {
            margin-top: 2rem;
            border-top: 1px solid #efefef;
            padding: 1em 2em 0 2em;
            font-size: 85%;
            color: #999;
        }
        a:active,
        a:link,
        a:visited {
            color: #dd4814;
        }
        .button {
            display: inline-block;
            margin-top: 1.5rem;
            padding: 0.65rem 1rem;
            border-radius: 0.35rem;
            background: #dd4814;
            color: #fff !important;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="wrap">
        <h1>404</h1>

        <p><?= esc($message) ?></p>
        <a class="button" href="<?= esc(site_url('/'), 'attr') ?>">
            <?= esc((string) lang('Error.buttonHome')) ?>
        </a>
    </div>
</body>
</html>
