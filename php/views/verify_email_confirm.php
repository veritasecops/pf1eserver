<?php
$blocks['auth_heading'] ??= function($c) use (&$blocks) {
    echo 'Confirm your email.';
};
$blocks['auth_intro'] ??= function($c) use (&$blocks) {
    echo 'Confirm that you received this link at your account email address.';
};
$blocks['auth_form'] ??= function($c) use (&$blocks) {
    echo '<form method="post" action="/verify-email/';
    echo escaped(($c['token'] ?? null));
    echo '" class="stack">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<button class="button primary full-button" type="submit">Verify email address ';
    echo escaped($c['icon']('check'));
    echo '</button></form>';
};
$blocks['auth_after'] ??= function($c) use (&$blocks) {
    echo '<p class="account-note">Opening a link does not use it. Select Verify email address to confirm.</p>';
};
viewFile('login.html', $c, $blocks);
