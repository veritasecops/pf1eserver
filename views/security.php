<?php
$macros = viewFile('components.html', $c, [], true);
$c['icon'] = $macros['icon'];
$c['field'] = $macros['field'];
$c['csrf_input'] = $macros['csrf_input'];
$blocks['content'] ??= function($c) use (&$blocks) {
    echo '<div class="page-heading"><div><span class="overline">PROTECT YOUR ADVENTURES</span><h1>Account security</h1><p>Passwords and an authenticator, working together.</p></div><a class="button" href="/account/password">';
    echo escaped($c['icon']('key'));
    echo 'Change password</a></div><div class="detail-grid"><div class="stack"><section class="card padded"><div class="row between"><div class="row"><span class="large-icon compact">';
    echo escaped($c['icon']('shield'));
    echo '</span><div><h2>Two-factor authentication</h2><p class="hint">An extra verification step when you sign in.</p></div></div><span class="badge ';
    echo escaped((truth(viewAttr(($c['user'] ?? null), 'totp_enabled')) ? 'green' : ''));
    echo '">';
    echo escaped((truth(viewAttr(($c['user'] ?? null), 'totp_enabled')) ? 'Enabled' : (truth(viewAttr(($c['user'] ?? null), 'totp_required')) ? 'Required' : 'Optional')));
    echo '</span></div>';
    if (truth(viewAttr(($c['user'] ?? null), 'totp_enabled'))) {
        echo '<div class="security-enabled">';
        echo escaped($c['icon']('check'));
        echo 'Your authenticator is connected.</div><p class="muted">You have ';
        echo escaped(($c['recovery_count'] ?? null));
        echo ' unused recovery code';
        echo escaped((truth((op('NotEq', ($c['recovery_count'] ?? null), 1))) ? 's' : null));
        echo '.</p>';
    } elseif (truth(($c['pending'] ?? null))) {
        echo '<div class="form-divider">1. Add Pathkeeper to your authenticator</div><p class="hint">Scan this code with your authenticator app. Setup expires after ten minutes.</p><div class="qr-container"><img src="/account/security/qr.svg" width="220" height="220" alt="Authenticator enrollment QR code"></div><label class="field"><span>Manual authenticator secret</span><input class="mono" value="';
        echo escaped(($c['manual_secret'] ?? null));
        echo '" readonly aria-label="Manual authenticator secret"></label><p class="hint">If you cannot scan, add a time-based, six-digit account manually with this secret.</p><div class="form-divider">2. Confirm the six-digit code</div><form method="post" action="/account/security/enable" class="stack">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo escaped($c['field']('Authenticator code', 'code', required: true, autocomplete: 'one-time-code', attrs: 'inputmode="numeric" pattern="[0-9]{6}" maxlength="6"'));
        echo '<button class="button primary">';
        echo escaped($c['icon']('check'));
        echo 'Enable two-factor authentication</button></form>';
    } else {
        echo '<p class="section-space muted">Use an authenticator app that supports time-based codes. Scan a QR code, confirm one code, then save your recovery codes.</p><form method="post" action="/account/security/setup" class="stack section-space">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo escaped($c['field']('Current password', 'current_password', type: 'password', required: true, autocomplete: 'current-password'));
        echo '<button class="button primary">';
        echo escaped($c['icon']('shield'));
        echo 'Set up authenticator</button></form>';
    }
    echo '</section>';
    if (truth(viewAttr(($c['user'] ?? null), 'totp_enabled'))) {
        echo '<section class="card padded"><h2>Replace recovery codes</h2><p class="hint">Create ten new one-time codes. Existing recovery codes will stop working. Save the new codes when shown; they cannot be displayed again.</p><form method="post" action="/account/security/recovery" class="stack">';
        echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
        echo '<div class="form-grid">';
        echo escaped($c['field']('Current password', 'current_password', type: 'password', required: true, autocomplete: 'current-password'));
        echo escaped($c['field']('Fresh authenticator or recovery code', 'code', required: true, autocomplete: 'one-time-code'));
        echo '</div><div class="form-actions"><button class="button">';
        echo escaped($c['icon']('key'));
        echo 'Replace recovery codes</button></div></form></section>';
        if (truth(((truth($_v = !truth(viewAttr(($c['user'] ?? null), 'totp_required')))) ? (op('NotEq', viewAttr(($c['user'] ?? null), 'role'), 'admin')) : $_v))) {
            echo '<section class="card padded danger-card"><h2>Disable two-factor authentication</h2><p class="hint">Your account will return to password-only sign-in.</p><form method="post" action="/account/security/disable" class="stack">';
            echo escaped($c['csrf_input'](($c['csrf'] ?? null)));
            echo '<div class="form-grid">';
            echo escaped($c['field']('Current password', 'current_password', type: 'password', required: true, autocomplete: 'current-password'));
            echo escaped($c['field']('Fresh authenticator or recovery code', 'code', required: true, autocomplete: 'one-time-code'));
            echo '</div><div class="form-actions"><button class="button danger">Disable two-factor authentication</button></div></form></section>';
        }
    }
    echo '</div><aside class="stack top-aligned"><section class="card padded"><h2>Keep a way back in.</h2><ul class="plain-list"><li><strong>Authenticator codes</strong><p>Six digits, refreshed every 30 seconds. Each accepted code works once.</p></li><li><strong>Recovery codes</strong><p>Single-use alternatives when your authenticator is unavailable. Keep them somewhere private.</p></li><li><strong>Lost both?</strong><p>An Admin can reset your authenticator. You will need to enroll again at your next sign-in.</p></li></ul><a class="text-button" href="/help/two-factor">Authenticator guide ';
    echo escaped($c['icon']('arrow'));
    echo '</a></section></aside></div>';
};
viewFile('base.html', $c, $blocks);
