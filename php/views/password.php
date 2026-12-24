<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">ACCOUNT SECURITY</span><h1>Change your password</h1><p>';
    echo escaped((truth(viewAttr(($c['user'] ?? null), 'must_change_password')) ? 'Replace your temporary password before continuing.' : 'Choose a unique passphrase for your account.'));
    echo '</p></div></div><section class="card padded narrow"><form method="post" action="/account/password" class="stack">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo escaped($c['field']('Current password', 'current_password', type: 'password', required: true, autocomplete: 'current-password'));
    echo escaped($c['field']('New password', 'new_password', type: 'password', required: true, autocomplete: 'new-password', help: 'Use 12–128 characters.', attrs: 'minlength="12" maxlength="128"'));
    echo escaped($c['field']('Confirm new password', 'confirm_password', type: 'password', required: true, autocomplete: 'new-password', attrs: 'minlength="12" maxlength="128"'));
    if (truth(viewAttr(($c['user'] ?? null), 'totp_enabled'))) {
        echo escaped($c['field']('Authenticator or recovery code', 'code', required: true, autocomplete: 'one-time-code'));
    }
    echo '<p class="hint">Other devices will be signed out after the change.</p><div class="form-actions"><button class="button primary">';
    echo escaped($c['icon']('key'));
    echo 'Change password</button></div></form></section>';
};
viewFile('base.html', $c, $blocks);
