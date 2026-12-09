<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$auth = (string) file_get_contents($root . '/themes/default/Assets/css/modules/auth.css');
$ucp = (string) file_get_contents($root . '/themes/default/Assets/css/modules/ucp.css');
$login = (string) file_get_contents($root . '/themes/default/modules/auth/login.tpl');
$navigation = (string) file_get_contents($root . '/modules/ucp/Views/navigation.tpl');

foreach ([
    ".page-auth .auth-remember input[type='checkbox']",
    'appearance: auto;', 'width: 1.15rem;', 'height: 1.15rem;',
    'flex: 0 0 1.15rem;', 'accent-color:', ':focus-visible',
    'outline: 2px solid #6fa9cf !important;',
] as $expected) {
    if (!str_contains($auth, $expected)) {
        throw new RuntimeException('Default login checkbox visibility is incomplete: ' . $expected);
    }
}
if (!str_contains($login, 'id="auth-remember"')
    || !str_contains($login, 'name="remember"')
    || !str_contains($login, 'for="auth-remember"')
    || !str_contains($login, 'type="checkbox"')) {
    throw new RuntimeException('The visible remember checkbox must retain its native label and form value.');
}

foreach ([
    '.page-ucp .ucp-navigation ul', 'grid-template-columns: minmax(0, 1fr);',
    'overflow: visible;', 'white-space: normal;', 'order: initial;',
    '@media (max-width: 48rem)', '.page-ucp .ucp-layout > aside',
    'flex-direction: column;', '.page-ucp .ucp-avatar-link', 'align-self: center;',
    'width: 6rem;', 'height: 6rem;',
] as $expected) {
    if (!str_contains($ucp, $expected)) {
        throw new RuntimeException('Default UCP vertical/mobile navigation is incomplete: ' . $expected);
    }
}
if (strpos($navigation, 'class="ucp-avatar-link"') >= strpos($navigation, 'class="ucp-navigation"')) {
    throw new RuntimeException('The UCP avatar must precede the menu in document and keyboard order.');
}

echo "Default account layout contract passed: visible native checkbox, vertical navigation and mobile avatar above the menu.\n";
