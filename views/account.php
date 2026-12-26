<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['area'] = $macros['area'];
$c['csrf_input'] = $macros['csrf_input'];
$c['role_badge'] = $macros['role_badge'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">YOUR PLACE AT THE TABLE</span><h1>My profile</h1><p>Keep your account details up to date.</p></div><a class="button" href="/account/security">';
    echo escaped($c['icon']('shield'));
    echo 'Account security</a></div><div class="detail-grid"><div class="stack"><section class="card profile-summary"><span class="avatar extra-large">';
    echo escaped(viewFilter('initials', viewAttr(($c['user'] ?? null), 'name')));
    echo '</span><div><h2>';
    echo escaped(viewAttr(($c['user'] ?? null), 'name'));
    echo '</h2><p>';
    echo escaped(viewAttr(($c['user'] ?? null), 'email'));
    echo '</p>';
    echo escaped($c['role_badge'](viewAttr(($c['user'] ?? null), 'role')));
    echo '</div></section><section class="card padded"><h2>Profile details</h2><form method="post" action="/account" class="stack section-space">';
    echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
    echo '<div class="form-grid">';
    echo escaped($c['field']('Display name', 'name', viewAttr(($c['user'] ?? null), 'name'), required: true, autocomplete: 'name'));
    echo escaped($c['field']('Email address', 'email', viewAttr(($c['user'] ?? null), 'email'), 'email', true, autocomplete: 'email'));
    echo '<label class="field"><span>Time zone</span><select name="timezone">';
    $old1 = $c; $items1 = seq(($c['zones'] ?? null));
    foreach (array_values($items1) as $i1 => $c['zone']) {
        $c["loop"] = (object)["index0"=>$i1,"index"=>$i1+1,"first"=>$i1===0,"last"=>$i1+1===count($items1)];
        echo '<option value="';
        echo escaped(($c['zone'] ?? null));
        echo '" ';
        echo escaped((truth((op('Eq', ($c['zone'] ?? null), viewAttr(($c['user'] ?? null), 'timezone')))) ? 'selected' : null));
        echo '>';
        echo escaped(($c['zone'] ?? null));
        echo '</option>';
    }
    $c = $old1;
    echo '</select></label></div>';
    echo escaped($c['area']('About you', 'bio', viewAttr(($c['user'] ?? null), 'bio')));
    echo '<div class="form-divider">When changing your email</div><p class="hint">Confirm your password and, when enabled, a fresh authenticator or recovery code. Leave these blank for a name, time-zone, or bio update.</p><div class="form-grid">';
    echo escaped($c['field']('Current password', 'current_password', type: 'password', autocomplete: 'current-password'));
    if (truth(viewAttr(($c['user'] ?? null), 'totp_enabled'))) {
        echo escaped($c['field']('Authenticator or recovery code', 'code', autocomplete: 'one-time-code'));
    }
    echo '</div><div class="form-actions"><button class="button primary">';
    echo escaped($c['icon']('check'));
    echo 'Save profile</button></div></form></section></div><aside class="stack top-aligned"><section class="card padded"><h2>Your account</h2><dl class="facts"><div><dt>Role</dt><dd>';
    echo escaped(viewAttr(($c['roles'] ?? null), viewAttr(($c['user'] ?? null), 'role')));
    echo '</dd></div><div><dt>Created</dt><dd>';
    echo escaped(viewFilter('date', viewAttr(($c['user'] ?? null), 'created_at')));
    echo '</dd></div><div><dt>Email</dt><dd>';
    echo escaped((truth(viewAttr(($c['user'] ?? null), 'email_verified_at')) ? 'Verified' : 'Not verified'));
    echo ' <a class="text-button" href="/account/verify-email">Manage verification</a></dd></div><div><dt>Two-factor</dt><dd>';
    echo escaped((truth(viewAttr(($c['user'] ?? null), 'totp_enabled')) ? 'Enabled' : 'Not enrolled'));
    echo '</dd></div></dl><div class="stack"><a class="text-button" href="/characters">Your characters ';
    echo escaped($c['icon']('arrow'));
    echo '</a><a class="text-button" href="/campaigns">Your campaigns ';
    echo escaped($c['icon']('arrow'));
    echo '</a><a class="text-button" href="/account/password">Change password ';
    echo escaped($c['icon']('arrow'));
    echo '</a></div></section></aside></div>';
};
viewFile('base.html', $c, $blocks);
