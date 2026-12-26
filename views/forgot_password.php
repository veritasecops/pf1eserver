<?php
$blocks['auth_heading'] ??= function($c) use (&$blocks) {
    echo 'Forgot your password?';
};
$blocks['auth_intro'] ??= function($c) use (&$blocks) {
    echo 'Enter your account email to request a password reset link.';
};
$blocks['auth_form'] ??= function($c) use (&$blocks) {
    echo '
';
    if (truth(($c['notice'] ?? null))) {
        echo '<div class="email-notice" role="status">';
        echo escaped(($c['notice'] ?? null));
        echo '</div>';
    }
    echo '
<form method="post" action="/forgot-password" class="stack">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '
  ';
    echo escaped($c['field']('Email address', 'email', type: 'email', required: true, autocomplete: 'email'));
    echo '
  <button class="button primary full-button" type="submit">Send reset link ';
    echo escaped($c['icon']('arrow'));
    echo '</button>
</form>
';
};
$blocks['auth_after'] ??= function($c) use (&$blocks) {
    echo '<p class="account-note">Reset links expire in one hour. Your authenticator remains required if enabled.</p><a class="text-button" href="/login">Return to sign in</a>';
};
viewFile('login.html', $c, $blocks);
