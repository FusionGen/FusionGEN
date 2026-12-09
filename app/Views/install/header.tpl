<!doctype html>
<html lang="{$locale}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>{$pageTitle} · FusionGEN</title>
    <link rel="stylesheet" href="{$bootstrapCssUrl}">
    <link rel="stylesheet" href="{$installerCssUrl}">
</head>
<body
    class="installer-body"
    data-installer-page
    data-ajax-error="{lang('ajaxError', 'installer')}"
    data-working-label="{lang('working', 'installer')}"
>
<div class="installer-orb installer-orb-one" aria-hidden="true"></div>
<div class="installer-orb installer-orb-two" aria-hidden="true"></div>

<div class="container installer-shell" data-installer-shell>
    <header class="installer-header">
        <div class="installer-brand">
            <span class="installer-brand-mark" aria-hidden="true">FG</span>
            <span>
                <strong>FusionGEN</strong>
            </span>
        </div>
        <div class="installer-header-tools">
            <form class="installer-language" action="{$languageUrl}" method="get" data-language-form>
                <label class="visually-hidden" for="installer-language">{lang('selectLanguage', 'installer')}</label>
                <select class="form-select form-select-sm" id="installer-language" name="lang" data-language-select>
                    {foreach $languages as $language}
                        <option value="{$language.code}"{if $language.selected} selected{/if}>{$language.label}</option>
                    {/foreach}
                </select>
                <button class="btn btn-sm btn-outline-light" type="submit">{lang('applyLanguage', 'installer')}</button>
            </form>
        </div>
    </header>

    <nav class="installer-progress" aria-label="{lang('installationProgress', 'installer')}">
        <div class="installer-progress-meta">
            <span>{$stepCounter}</span>
            <strong>{$pageTitle}</strong>
        </div>
        <div class="progress installer-progress-bar step-{$currentStep}" role="progressbar" aria-valuemin="1" aria-valuemax="{$stepCount}" aria-valuenow="{$currentStep}">
            <div class="progress-bar"></div>
        </div>
        <ol class="installer-steps">
            {foreach $steps as $installerStep}
                <li class="installer-step{if $installerStep.number < $currentStep} is-complete{elseif $installerStep.number == $currentStep} is-current{/if}"{if $installerStep.number == $currentStep} aria-current="step"{/if}>
                    <span class="installer-step-number" aria-hidden="true">
                        {if $installerStep.number < $currentStep}✓{else}{$installerStep.number}{/if}
                    </span>
                    <span class="installer-step-label">{$installerStep.label}</span>
                </li>
            {/foreach}
        </ol>
    </nav>

    <div class="alert alert-danger d-none installer-ajax-error" role="alert" tabindex="-1" data-ajax-feedback></div>

    <main id="installer-content" class="installer-card" tabindex="-1">
