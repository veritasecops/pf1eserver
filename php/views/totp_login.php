<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['public_content'] ??= function($c) use (&$blocks) {
    echo '<main class="auth-centered"><a class="brand dark-text" href="/login"><img src="/static/mark.svg" width="40" height="40" alt=""><strong>Pathkeeper</strong></a><section class="card auth-box"><span class="large-icon">';
    echo escaped($c['icon']('shield'));
    echo '</span><div class="overline">ONE MORE STEP</div><h1>Verify your sign-in.</h1><p class="intro">Enter the six-digit code from your authenticator app, or an unused recovery code.</p>';
    if (truth(($c['error'] ?? null))) {
        echo '<div class="error" role="alert">';
        echo escaped(($c['error'] ?? null));
        echo '</div>';
    }
    echo '<form method="post" action="/login/totp" class="stack">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo escaped($c['field']('Authenticator or recovery code', 'code', required: true, autocomplete: 'one-time-code', attrs: 'autofocus maxlength="100"'));
    echo '<button class="button primary full-button">Verify & sign in ';
    echo escaped($c['icon']('arrow'));
    echo '</button></form><p class="hint">Codes can be used once. If you just used a code, wait for the next one. This sign-in step expires after five minutes.</p><form method="post" action="/logout">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<button class="text-button">Use another account</button></form></section><a class="text-button" href="/help/two-factor">Lost access to your authenticator?</a></main>';
};
viewFile('base.html', $c, $blocks);
