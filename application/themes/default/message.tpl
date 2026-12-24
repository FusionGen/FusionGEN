{*
 * Default Theme Series
 * Templates / Standalone Message
 * Origin: FusionGEN
 * Modified by: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *}

{$headlineSize = $size|default:56|trim}
{if ($headlineSize|regex_replace:'/^[0-9]+([.][0-9]+)?$/D':'') != '' || $headlineSize <= 0}
    {$headlineSize = 56}
{/if}

<!DOCTYPE html>
<html lang="{lang('abbreviation', 'main')|escape:'html'}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$title|escape:'html'}</title>
    <link rel="stylesheet" href="{$CI->template->style_path|escape:'html'}utility.css">
    <style>
        body.announcement {
            margin: 0;
            padding: 1rem;
            background: var(--fgen-background);
            color: var(--fgen-text);
            font-family: var(--fgen-font-body);
            font-size: var(--fgen-font-size);
            line-height: var(--fgen-line-height);
        }

        .announcement-content {
            max-width: 48rem;
            margin-inline: auto;
            overflow-wrap: anywhere;
            text-align: center;
        }

        .announcement-content h1 {
            margin: 0 0 1.5rem;
            color: var(--fgen-heading);
            font-size: {$headlineSize}px;
            font-weight: var(--fgen-font-weight-bold);
            line-height: var(--fgen-heading-line-height);
        }

        .announcement-message :is(img, video, iframe) {
            max-width: 100%;
        }

        .announcement-message a {
            color: var(--fgen-accent);
        }
    </style>
</head>
<body class="fgen-theme announcement">
    <main class="announcement-content">
        <h1>{$headline|escape:'html'}</h1>
        <div class="announcement-message">
            {$message}
        </div>
    </main>
</body>
</html>
