<?php
$blocks['auth_heading'] ??= function($c) use (&$blocks) {
    echo 'Choose your password.';
};
$blocks['auth_intro'] ??= function($c) use (&$blocks) {
    echo 'Use 12–128 characters. This link can be used once.';
};
$blocks['auth_form'] ??= function($c) use (&$blocks) {
    echo '
<form method="post" action="/reset-password/';
    echo escaped(($c['token'] ?? null));
    echo '" class="stack">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '
  ';
    echo escaped($c['field']('New password', 'new_password', type: 'password', required: true, autocomplete: 'new-password', attrs: 'minlength="12" maxlength="128"'));
    echo '
  ';
    echo escaped($c['field']('Confirm password', 'confirm_password', type: 'password', required: true, autocomplete: 'new-password', attrs: 'minlength="12" maxlength="128"'));
    echo '
  ';
    if (truth(($c['needs_mfa'] ?? null))) {
        echo escaped($c['field']('Authenticator or recovery code', 'code', required: true, autocomplete: 'one-time-code'));
    }
    echo '
  <button class="button primary full-button" type="submit">Save password ';
    echo escaped($c['icon']('arrow'));
    echo '</button>
</form>
';
};
$blocks['auth_after'] ??= function($c) use (&$blocks) {
    echo '<p class="account-note">Changing your password signs out existing sessions. Two-factor authentication stays enabled.</p><a class="text-button" href="/forgot-password">Request a new link</a>';
};
viewFile('login.html', $c, $blocks);
