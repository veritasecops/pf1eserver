<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['auth_heading'] ??= function($c) use (&$blocks) {
    echo 'Create your account.';
};
$blocks['auth_intro'] ??= function($c) use (&$blocks) {
    echo 'Start as a Player. Bring your characters to the table.';
};
$blocks['auth_form'] ??= function($c) use (&$blocks) {
    echo '
<form method="post" action="/signup" class="stack">
  ';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '
  ';
    echo escaped($c['field']('Display name', 'name', viewFilter('default', ($c['name'] ?? null), ''), required: true, autocomplete: 'name', attrs: 'maxlength="100"'));
    echo '
  ';
    echo escaped($c['field']('Email address', 'email', viewFilter('default', ($c['email'] ?? null), ''), 'email', true, autocomplete: 'email', attrs: 'maxlength="190"'));
    echo '
  ';
    echo escaped($c['field']('Password', 'password', type: 'password', required: true, autocomplete: 'new-password', help: 'Use 12–128 characters.', attrs: 'minlength="12" maxlength="128"'));
    echo '
  ';
    echo escaped($c['field']('Confirm password', 'confirm_password', type: 'password', required: true, autocomplete: 'new-password', attrs: 'minlength="12" maxlength="128"'));
    echo '
  <button class="button primary full-button" type="submit">Create Player account ';
    echo escaped($c['icon']('arrow'));
    echo '</button>
</form>
';
};
$blocks['auth_after'] ??= function($c) use (&$blocks) {
    echo '
<p class="account-note">All public sign-ups create Player accounts.<br>An Admin can grant Game Master or Admin access.</p>
<div class="login-switch">Already have an account? <a class="text-button" href="/login">Sign in</a></div>
<a class="text-button" href="/help/signup">';
    echo escaped($c['icon']('help'));
    echo 'Help with sign-up</a>
';
};
viewFile('login.html', $c, $blocks);
