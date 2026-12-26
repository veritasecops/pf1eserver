<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$c['reauth'] = $macros['reauth'];
$c['role_badge'] = $macros['role_badge'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<a href="/administration" class="text-button back-link">';
    echo escaped($c['icon']('back'));
    echo 'User directory</a><div class="page-heading"><div><span class="overline">ACCOUNT MANAGEMENT</span><h1>';
    echo escaped((truth(($c['target'] ?? null)) ? op('Add', 'Manage ', viewAttr(($c['target'] ?? null), 'name')) : 'Create a user'));
    echo '</h1><p>';
    echo escaped((truth(($c['target'] ?? null)) ? 'Change account details, permissions, or sign-in access.' : 'Give someone a place at your table.'));
    echo '</p></div>';
    if (truth(($c['target'] ?? null))) {
        echo escaped($c['role_badge'](viewAttr(($c['target'] ?? null), 'role')));
    }
    echo '</div><div class="detail-grid"><div class="stack"><section class="card padded"><h2>Account details</h2><form class="stack section-space" method="post" action="/administration/users';
    echo escaped((truth(($c['target'] ?? null)) ? (viewString('/') . viewString(viewAttr(($c['target'] ?? null), 'id'))) : ''));
    echo '">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<div class="form-grid">';
    echo escaped($c['field']('Display name', 'name', (truth(($c['target'] ?? null)) ? viewAttr(($c['target'] ?? null), 'name') : ''), required: true, attrs: 'maxlength="100"'));
    echo escaped($c['field']('Email address', 'email', (truth(($c['target'] ?? null)) ? viewAttr(($c['target'] ?? null), 'email') : ''), 'email', true, autocomplete: 'off'));
    echo '<label class="field"><span>Role</span><select name="role" id="role-select">';
    $old1 = $c; $items1 = seq(method(($c['roles'] ?? null), 'items'));
    foreach (array_values($items1) as $i1 => [$c['value'], $c['label']]) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['value'] ?? null));
        echo '" ';
        echo escaped((truth(((truth($_v = ($c['target'] ?? null))) ? (op('Eq', viewAttr(($c['target'] ?? null), 'role'), ($c['value'] ?? null))) : $_v)) ? 'selected' : null));
        echo '>';
        echo escaped(($c['label'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '</select></label>';
    if (truth(!truth(($c['target'] ?? null)))) {
        echo escaped($c['field']('Temporary password', 'password', type: 'password', required: true, help: '12–128 characters. The user must replace it at sign-in.', autocomplete: 'new-password', attrs: 'minlength="12" maxlength="128"'));
    }
    echo '</div><label class="checkbox"><input name="active" type="checkbox" ';
    echo escaped((truth(((truth($_v = !truth(($c['target'] ?? null)))) ? $_v : viewAttr(($c['target'] ?? null), 'active'))) ? 'checked' : null));
    echo '><span><strong>Account enabled</strong><span class="secondary-text">Disabled users cannot sign in and lose existing sessions.</span></span></label><label class="checkbox"><input name="totp_required" id="totp-required" type="checkbox" ';
    echo escaped((truth(((truth($_v = ($c['target'] ?? null))) ? viewAttr(($c['target'] ?? null), 'totp_required') : $_v)) ? 'checked' : null));
    echo '><span><strong>Require two-factor authentication</strong><span class="secondary-text">Always required for Admins. Users enroll their own authenticator.</span></span></label>';
    if (truth(($c['target'] ?? null))) {
        echo escaped($c['reauth'](($c['user'] ?? null)));
    }
    echo '<div class="form-actions"><a href="/administration" class="button">Cancel</a><button class="button primary">';
    echo escaped($c['icon']('check'));
    echo escaped((truth(($c['target'] ?? null)) ? 'Save account' : 'Create user'));
    echo '</button></div></form></section>';
    if (truth(($c['target'] ?? null))) {
        echo '<section class="card padded"><h2>Reset password</h2><p class="hint">Set a temporary password. Other sessions will be revoked; existing two-factor authentication stays enabled.</p><form method="post" action="/administration/users/';
        echo escaped(viewAttr(($c['target'] ?? null), 'id'));
        echo '/password" class="stack">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo escaped($c['field']('New temporary password', 'new_password', type: 'password', required: true, autocomplete: 'new-password', attrs: 'minlength="12" maxlength="128"'));
        echo escaped($c['reauth'](($c['user'] ?? null)));
        echo '<div class="form-actions"><button class="button">';
        echo escaped($c['icon']('key'));
        echo 'Reset password</button></div></form></section><section class="card padded"><h2>Reset a lost authenticator</h2><p class="hint">Revoke this user\'s authenticator, recovery codes, and sessions. They must enroll a new authenticator after signing in with their password.</p><form method="post" action="/administration/users/';
        echo escaped(viewAttr(($c['target'] ?? null), 'id'));
        echo '/totp-reset" class="stack">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo escaped($c['field']('Type the user’s email to confirm', 'confirm_email', type: 'email', required: true));
        echo escaped($c['reauth'](($c['user'] ?? null)));
        echo '<div class="form-actions"><button class="button">';
        echo escaped($c['icon']('shield'));
        echo 'Reset authenticator</button></div></form></section><section class="card padded danger-card"><h2>Delete account</h2><p class="hint">Permanently delete ';
        echo escaped(viewAttr(($c['target'] ?? null), 'name'));
        echo ', their ';
        echo escaped(viewAttr(($c['counts'] ?? null), 'characters'));
        echo ' owned character(s), and ';
        echo escaped(viewAttr(($c['counts'] ?? null), 'campaigns'));
        echo ' owned campaign(s). Other players keep their characters, detached from deleted campaigns. There is no undo.</p><form method="post" action="/administration/users/';
        echo escaped(viewAttr(($c['target'] ?? null), 'id'));
        echo '/delete" class="stack">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo escaped($c['field']('Type the user’s email to confirm', 'confirm_email', type: 'email', required: true));
        echo escaped($c['reauth'](($c['user'] ?? null)));
        echo '<div class="form-actions"><button class="button danger">';
        echo escaped($c['icon']('trash'));
        echo 'Permanently delete user</button></div></form></section>';
    }
    echo '</div><aside class="stack top-aligned"><section class="card padded"><span class="large-icon">';
    echo escaped($c['icon']('shield'));
    echo '</span><h2>Clear roles. Clear access.</h2><ul class="plain-list"><li><strong>Player</strong><p>Manage their own characters. Join campaigns by invitation.</p></li><li><strong>Game Master</strong><p>Manage their campaigns, their own characters, and joined members\' characters assigned to their campaigns.</p></li><li><strong>Admin</strong><p>Manage users, campaigns, and characters across the instance.</p></li></ul><a class="text-button" href="/help/roles">Full permission guide ';
    echo escaped($c['icon']('arrow'));
    echo '</a></section>';
    if (truth(($c['target'] ?? null))) {
        echo '<section class="card padded"><h3>Account overview</h3><dl class="facts"><div><dt>Created</dt><dd>';
        echo escaped(viewFilter('date', viewAttr(($c['target'] ?? null), 'created_at')));
        echo '</dd></div><div><dt>Last sign-in</dt><dd>';
        echo escaped(viewFilter('date', viewAttr(($c['target'] ?? null), 'last_login')));
        echo '</dd></div><div><dt>Two-factor</dt><dd>';
        echo escaped((truth(viewAttr(($c['target'] ?? null), 'totp_enabled')) ? 'Enabled' : 'Not enrolled'));
        echo '</dd></div><div><dt>Characters</dt><dd>';
        echo escaped(viewAttr(($c['counts'] ?? null), 'characters'));
        echo '</dd></div><div><dt>Campaigns</dt><dd>';
        echo escaped(viewAttr(($c['counts'] ?? null), 'campaigns'));
        echo '</dd></div></dl></section>';
    }
    echo '</aside></div>';
};
viewFile('base.html', $c, $blocks);
