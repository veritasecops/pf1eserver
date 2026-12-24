<?php

function auth__safe_next($path) {
    return (truth(pk_re_fullmatch('/join/[A-Za-z0-9_-]{20,100}', ((truth($_v = $path)) ? $_v : ''))) ? $path : '/');
}

function auth__signup_page($request, $db = null) {
    $ctx = security__context($request, $db);
    if (truth(attr($ctx, 'user'))) {
        return ui__redirect($ctx, '/');
    }
    attr($ctx, 'session')->next_path = auth__safe_next(method(attr($request, 'query_params'), 'get', 'next', attr(attr($ctx, 'session'), 'next_path')));
    pk_commit($db);
    return ui__render($ctx, 'signup.html', ...['title' => 'Create a Player account']);
}

function auth__signup($request, $db = null) {
    $ctx = security__context($request, $db);
    if (truth(attr($ctx, 'user'))) {
        return ui__redirect($ctx, '/');
    }
    $form = security__read_form($ctx);
    security__throttle('signup-ip', security__request_ip($request), 10, 15);
    $failure = function($message, $status = 422) use (&$ctx, &$form) {
        $response = ui__render($ctx, 'signup.html', ...['title' => 'Create a Player account', 'error' => $message, 'name' => sliceOf(pk_str(method($form, 'get', 'name', '')), null, 100, null), 'email' => sliceOf(pk_str(method($form, 'get', 'email', '')), null, 190, null)]);
        $response->status_code = $status;
        return $response;
    };
    try {
        $name = security__field($form, 'name', 100);
        $email = security__email_field($form);
        $password = pk_str(method($form, 'get', 'password', ''));
        if (truth(op('NotEq', $password, method($form, 'get', 'confirm_password')))) {
            return $failure('The passwords do not match.');
        }
        if (truth((method($db, 'scalar', method(pk_select(attr(model('User'), 'id')), 'where', op('Eq', attr(model('User'), 'email'), $email))) !== null))) {
            return $failure('An account already uses this email. Sign in or contact an Admin for recovery.', 409);
        }
        $encoded = security__hash_password($password);
    } catch (HttpFailure $error) {
        return $failure(attr($error, 'detail'), attr($error, 'status_code'));
    }
    $account = recordOf('User', ...['name' => $name, 'email' => $email, 'password_hash' => $encoded, 'role' => 'player', 'active' => true, 'must_change_password' => false, 'totp_required' => false, 'last_login' => pk_utcnow(), 'email_verification_required' => notifications__email_ready($db)]);
    try {
        method($db, 'add', $account);
        method($db, 'flush');
        security__rotate($ctx, $account);
        security__audit($db, $account, 'user.signed_up', 'Created a Player account through public sign-up.');
        notifications__account_email($db, $account);
        pk_commit($db);
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        method($db, 'rollback');
        return $failure('An account already uses this email. Sign in or contact an Admin for recovery.', 409);
    }
    return ui__redirect($ctx, attr(attr($ctx, 'session'), 'next_path'), 'Your Player account is ready. Welcome to Pathkeeper.');
}

function auth__login_page($request, $db = null) {
    $ctx = security__context($request, $db);
    if (truth(((truth($_v = attr($ctx, 'user'))) ? op('Eq', attr(attr($ctx, 'session'), 'phase'), 'authenticated') : $_v))) {
        return ui__redirect($ctx, '/');
    }
    if (truth(op('Eq', attr(attr($ctx, 'session'), 'phase'), 'mfa'))) {
        return ui__redirect($ctx, '/login/totp');
    }
    attr($ctx, 'session')->next_path = auth__safe_next(method(attr($request, 'query_params'), 'get', 'next', attr(attr($ctx, 'session'), 'next_path')));
    pk_commit($db);
    return ui__render($ctx, 'login.html', ...['title' => 'Welcome back']);
}

function auth__login($request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    $email = method(security__field($form, 'email', 190), 'lower');
    security__throttle('login-ip', security__request_ip($request), 30);
    security__throttle('login-account', $email, 10);
    $account = method($db, 'scalar', method(pk_select(model('User')), 'where', op('Eq', attr(model('User'), 'email'), $email)));
    $verified = security__password_ok(pk_str(method($form, 'get', 'password', '')), (truth($account) ? attr($account, 'password_hash') : 'DUMMY_HASH'));
    if (truth(((truth($_v = !truth($account))) ? $_v : ((truth($_v = !truth($verified))) ? $_v : !truth(attr($account, 'active')))))) {
        security__audit($db, null, 'login.failed', 'An unsuccessful sign-in attempt was recorded.');
        pk_commit($db);
        return ui__render($ctx, 'login.html', ...['title' => 'Welcome back', 'error' => 'Email or password is incorrect.', 'email' => $email]);
    }
    if (truth(pk_PASSWORDS_check_needs_rehash(attr($account, 'password_hash')))) {
        $account->password_hash = security__hash_password(pk_str(method($form, 'get', 'password', '')));
    }
    security__rotate($ctx, $account, (truth(attr($account, 'totp_enabled')) ? 'mfa' : 'authenticated'));
    if (truth(attr($account, 'totp_enabled'))) {
        return ui__redirect($ctx, '/login/totp');
    }
    $account->last_login = pk_utcnow();
    security__audit($db, $account, 'login.password', 'Signed in with a password; enrollment requirements are enforced separately.');
    return ui__redirect($ctx, attr(attr($ctx, 'session'), 'next_path'));
}

function auth__totp_page($request, $db = null) {
    $ctx = security__context($request, $db);
    if (truth(((truth($_v = op('NotEq', attr(attr($ctx, 'session'), 'phase'), 'mfa'))) ? $_v : !truth(attr($ctx, 'user'))))) {
        return ui__redirect($ctx, '/login');
    }
    return ui__render($ctx, 'totp_login.html', ...['title' => 'Verify your sign-in']);
}

function auth__totp_login($request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    if (truth(((truth($_v = op('NotEq', attr(attr($ctx, 'session'), 'phase'), 'mfa'))) ? $_v : !truth(attr($ctx, 'user'))))) {
        return ui__redirect($ctx, '/login');
    }
    security__throttle('login-mfa', pk_str(attr(attr($ctx, 'user'), 'id')), 8, 5);
    $account = method($db, 'scalar', method(method(method(pk_select(model('User')), 'where', op('Eq', attr(model('User'), 'id'), attr(attr($ctx, 'user'), 'id'))), 'with_for_update'), 'execution_options', ...['populate_existing' => true]));
    if (truth(((truth($_v = !truth($account))) ? $_v : ((truth($_v = !truth(attr($account, 'active')))) ? $_v : !truth(security__verify_factor($db, $account, security__field($form, 'code', 100))))))) {
        method($db, 'rollback');
        return ui__render($ctx, 'totp_login.html', ...['title' => 'Verify your sign-in', 'error' => 'That code is invalid or has already been used. Try a fresh code or an unused recovery code.']);
    }
    security__rotate($ctx, $account, ...['mfa' => true]);
    $account->last_login = pk_utcnow();
    security__audit($db, $account, 'login.mfa', 'Completed two-factor sign-in.');
    return ui__redirect($ctx, attr(attr($ctx, 'session'), 'next_path'));
}

function auth__logout($request, $db = null) {
    $ctx = security__context($request, $db);
    security__read_form($ctx);
    if (truth(attr($ctx, 'user'))) {
        security__audit($db, attr($ctx, 'user'), 'logout', 'Signed out.');
    }
    security__rotate($ctx, ...['phase' => 'anonymous']);
    return ui__redirect($ctx, '/login');
}

function auth__account_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx);
    return ui__render($ctx, 'account.html', ...['title' => 'My profile', 'zones' => pk_sorted(pk_available_timezones())]);
}

function auth__account_update($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx);
    $form = security__read_form($ctx);
    $email = security__email_field($form);
    $email_changed = op('NotEq', $email, attr($account, 'email'));
    if (truth($email_changed)) {
        security__reauthenticate($ctx, $form);
        security__revoke_sessions($db, attr($account, 'id'), attr(attr($ctx, 'session'), 'token_hash'));
    }
    $account->name = security__field($form, 'name', 100);
    $account->email = $email;
    $account->bio = security__field($form, 'bio', 2000, false);
    $zone = security__field($form, 'timezone', 80);
    try {
        pk_ZoneInfo($zone);
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        throw pk_HTTPException(422, 'Choose a valid time zone.');
    }
    $account->timezone = $zone;
    if (truth($email_changed)) {
        $account->email_verified_at = null;
        $account->email_verification_required = notifications__email_ready($db);
        notifications__invalidate_tokens($db, attr($account, 'id'));
        notifications__account_email($db, $account);
    }
    security__audit($db, $account, 'profile.updated', 'Updated their profile.');
    return ui__redirect($ctx, '/account', 'Your profile has been saved.');
}

function auth__password_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx, ...['allow_setup' => true]);
    return ui__render($ctx, 'password.html', ...['title' => 'Change password']);
}

function auth__password_update($request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx, ...['allow_setup' => true]);
    $form = security__read_form($ctx);
    $account = security__reauthenticate($ctx, $form);
    if (truth(op('NotEq', method($form, 'get', 'new_password'), method($form, 'get', 'confirm_password')))) {
        throw pk_HTTPException(422, 'The new passwords do not match.');
    }
    $account->password_hash = security__hash_password(pk_str(method($form, 'get', 'new_password', '')));
    $account->must_change_password = false;
    notifications__invalidate_tokens($db, attr($account, 'id'), new Bag(['reset', 'setup'], 'list'));
    security__revoke_sessions($db, attr($account, 'id'), attr(attr($ctx, 'session'), 'token_hash'));
    security__rotate($ctx, $account, ...['mfa' => attr(attr($ctx, 'session'), 'mfa_verified')]);
    security__audit($db, $account, 'password.changed', 'Changed their password and revoked other sessions.');
    notifications__password_notice($db, $account);
    return ui__redirect($ctx, attr(attr($ctx, 'session'), 'next_path'), 'Password changed. Other devices have been signed out.');
}

function auth__security_page($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx, ...['allow_setup' => true]);
    if (truth(attr($account, 'must_change_password'))) {
        return ui__redirect($ctx, '/account/password');
    }
    $pending = pk_bool(((truth($_v = attr($account, 'pending_totp'))) ? ((truth($_v = attr($account, 'pending_totp_at'))) ? op('Gt', attr($account, 'pending_totp_at'), op('Sub', pk_utcnow(), pk_timedelta(...['minutes' => 10]))) : $_v) : $_v));
    $count = method($db, 'scalar', method(method(pk_select(pk_func_count()), 'select_from', model('RecoveryCode')), 'where', op('Eq', attr(model('RecoveryCode'), 'user_id'), attr($account, 'id'))));
    return ui__render($ctx, 'security.html', ...['title' => 'Account security', 'pending' => $pending, 'manual_secret' => (truth($pending) ? security__decrypt(attr($account, 'pending_totp')) : ''), 'recovery_count' => $count]);
}

function auth__setup_totp($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx, ...['allow_setup' => true]);
    if (truth(attr($account, 'must_change_password'))) {
        return ui__redirect($ctx, '/account/password');
    }
    $form = security__read_form($ctx);
    if (truth(attr($account, 'totp_enabled'))) {
        throw pk_HTTPException(409, 'Two-factor authentication is already enabled.');
    }
    security__reauthenticate($ctx, $form);
    $account->pending_totp = security__encrypt(pk_pyotp_random_base32());
    $account->pending_totp_at = pk_utcnow();
    return ui__redirect($ctx, '/account/security');
}

function auth__totp_qr($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx, ...['allow_setup' => true]);
    if (truth(((truth($_v = attr($account, 'must_change_password'))) ? $_v : ((truth($_v = !truth(attr($account, 'pending_totp')))) ? $_v : ((truth($_v = !truth(attr($account, 'pending_totp_at')))) ? $_v : op('LtE', attr($account, 'pending_totp_at'), op('Sub', pk_utcnow(), pk_timedelta(...['minutes' => 10])))))))) {
        throw pk_HTTPException(404, 'Start authenticator setup again.');
    }
    $uri = method(pk_pyotp_TOTP(security__decrypt(attr($account, 'pending_totp'))), 'provisioning_uri', attr($account, 'email'), ...['issuer_name' => 'Pathkeeper']);
    return pk_qr_response($uri);
}

function auth__enable_totp($request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx, ...['allow_setup' => true]);
    $form = security__read_form($ctx);
    if (truth(attr(attr($ctx, 'user'), 'must_change_password'))) {
        return ui__redirect($ctx, '/account/password');
    }
    security__throttle('enroll', pk_str(attr(attr($ctx, 'user'), 'id')), 8, 5);
    $account = method($db, 'scalar', method(method(method(pk_select(model('User')), 'where', op('Eq', attr(model('User'), 'id'), attr(attr($ctx, 'user'), 'id'))), 'with_for_update'), 'execution_options', ...['populate_existing' => true]));
    if (truth(((truth($_v = attr($account, 'totp_enabled'))) ? $_v : ((truth($_v = !truth(attr($account, 'pending_totp')))) ? $_v : ((truth($_v = !truth(attr($account, 'pending_totp_at')))) ? $_v : op('LtE', attr($account, 'pending_totp_at'), op('Sub', pk_utcnow(), pk_timedelta(...['minutes' => 10])))))))) {
        throw pk_HTTPException(409, 'Start authenticator setup again.');
    }
    $code = security__field($form, 'code', 6);
    $totp = pk_pyotp_TOTP(security__decrypt(attr($account, 'pending_totp')));
    $now_counter = op('FloorDiv', pk_int(pk_time_time()), 30);
    $matched = pk_next((function() use (&$code, &$now_counter, &$totp) { $_out = new Bag([], 'list'); foreach (seq(new Bag([$now_counter, op('Sub', $now_counter, 1), op('Add', $now_counter, 1)], 'list')) as $counter) { if (!truth(((truth($_v = pk_re_fullmatch('[0-9]{6}', $code))) ? pk_hmac_compare_digest(method($totp, 'at', op('Mult', $counter, 30)), $code) : $_v))) continue; $_out[] = $counter; } return $_out; })(), null);
    if (truth(($matched === null))) {
        throw pk_HTTPException(422, 'The authenticator code is incorrect. Check your device\'s clock and try again.');
    }
    $account->totp_secret = attr($account, 'pending_totp');
    $account->pending_totp = null;
    $account->pending_totp_at = null;
    $account->totp_enabled = true;
    $account->last_totp_counter = $matched;
    $codes = security__make_recovery_codes($db, attr($account, 'id'));
    security__revoke_sessions($db, attr($account, 'id'), attr(attr($ctx, 'session'), 'token_hash'));
    security__rotate($ctx, $account, ...['mfa' => true]);
    security__audit($db, $account, 'mfa.enabled', 'Enabled authenticator two-factor authentication.');
    pk_commit($db);
    return ui__render($ctx, 'recovery_codes.html', ...['title' => 'Save your recovery codes', 'codes' => $codes]);
}

function auth__replace_recovery($request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx);
    $form = security__read_form($ctx);
    $account = security__reauthenticate($ctx, $form);
    if (truth(!truth(attr($account, 'totp_enabled')))) {
        throw pk_HTTPException(409, 'Enable two-factor authentication first.');
    }
    $codes = security__make_recovery_codes($db, attr($account, 'id'));
    security__audit($db, $account, 'mfa.recovery_replaced', 'Replaced all recovery codes.');
    pk_commit($db);
    return ui__render($ctx, 'recovery_codes.html', ...['title' => 'Save your recovery codes', 'codes' => $codes]);
}

function auth__disable_totp($request, $db = null) {
    $ctx = security__context($request, $db);
    security__authenticated($ctx);
    $form = security__read_form($ctx);
    $account = security__reauthenticate($ctx, $form);
    if (truth(((truth($_v = attr($account, 'totp_required'))) ? $_v : op('Eq', attr($account, 'role'), 'admin')))) {
        throw pk_HTTPException(403, 'Two-factor authentication is required for this account. An Admin can reset a lost authenticator.');
    }
    $account->totp_enabled = false;
    $account->totp_secret = null;
    $account->pending_totp = null;
    $account->pending_totp_at = null;
    $account->last_totp_counter = -(1);
    method(method(method($db, 'query', model('RecoveryCode')), 'filter', op('Eq', attr(model('RecoveryCode'), 'user_id'), attr($account, 'id'))), 'delete');
    security__revoke_sessions($db, attr($account, 'id'), attr(attr($ctx, 'session'), 'token_hash'));
    security__rotate($ctx, $account, ...['mfa' => false]);
    security__audit($db, $account, 'mfa.disabled', 'Disabled two-factor authentication.');
    return ui__redirect($ctx, '/account/security', 'Two-factor authentication has been disabled.');
}
