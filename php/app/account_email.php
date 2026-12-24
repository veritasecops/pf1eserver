<?php

function account_email__public_page($ctx, $name, ...$_kw) {
    $values = new Bag(array_filter($_kw, "is_string", ARRAY_FILTER_USE_KEY));
    return ui__render($ctx, $name, ...['user' => null, 'limited' => false, ...pairs($values)]);
}

function account_email__action_token($db, $raw, $purposes, $lock = false) {
    if (truth(!truth(pk_re_fullmatch('[A-Za-z0-9_-]{43}', $raw)))) {
        throw pk_HTTPException(404, 'This account link is invalid, expired, or already used. Request a new email.');
    }
    $record = method($db, 'get', model('AccountToken'), security__digest($raw));
    if (truth(((truth($_v = !truth($record))) ? $_v : op('NotIn', attr($record, 'purpose'), $purposes)))) {
        throw pk_HTTPException(404, 'This account link is invalid, expired, or already used. Request a new email.');
    }
    $query = method(pk_select(model('User')), 'where', op('Eq', attr(model('User'), 'id'), attr($record, 'user_id')));
    if (truth($lock)) {
        $query = method(method($query, 'with_for_update'), 'execution_options', ...['populate_existing' => true]);
    }
    $user = method($db, 'scalar', $query);
    if (truth($lock)) {
        $record = method($db, 'scalar', method(method(method(pk_select(model('AccountToken')), 'where', op('Eq', attr(model('AccountToken'), 'token_hash'), attr($record, 'token_hash'))), 'with_for_update'), 'execution_options', ...['populate_existing' => true]));
    }
    if (truth(((truth($_v = !truth($record))) ? $_v : ((truth($_v = attr($record, 'used_at'))) ? $_v : ((truth($_v = op('LtE', attr($record, 'expires_at'), pk_utcnow()))) ? $_v : ((truth($_v = !truth($user))) ? $_v : ((truth($_v = !truth(attr($user, 'active')))) ? $_v : ((truth($_v = op('NotEq', attr($user, 'email'), attr($record, 'email')))) ? $_v : ((truth($_v = op('NotIn', attr($record, 'purpose'), $purposes))) ? $_v : ((truth($_v = op('In', attr($record, 'purpose'), new Bag(['reset', 'setup'], 'set')))) ? op('NotEq', attr($record, 'password_digest'), security__digest(attr($user, 'password_hash'))) : $_v)))))))))) {
        throw pk_HTTPException(404, 'This account link is invalid, expired, or already used. Request a new email.');
    }
    return new Bag([$record, $user], 'list');
}

function account_email__forgot_page($request, $db = null) {
    $ctx = security__context($request, $db);
    return account_email__public_page($ctx, 'forgot_password.html', ...['title' => 'Forgot password']);
}

function account_email__forgot_password($request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    security__throttle('reset-ip', security__request_ip($request), 10, 15);
    $email = security__email_field($form);
    security__throttle('reset-email', $email, 3, 60);
    $user = method($db, 'scalar', method(pk_select(model('User')), 'where', op('Eq', attr(model('User'), 'email'), $email), method(attr(model('User'), 'active'), 'is_', true)));
    if (truth(((truth($_v = $user)) ? notifications__email_ready($db) : $_v))) {
        notifications__account_email($db, $user, 'reset');
    }
    pk_commit($db);
    return account_email__public_page($ctx, 'forgot_password.html', ...['title' => 'Check your email', 'notice' => setting('account_email_GENERIC_RESET')]);
}

function account_email__reset_page($token, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__throttle('reset-link-ip', security__request_ip($request), 60, 15);
    [$_, $account] = account_email__action_token($db, $token, new Bag(['reset', 'setup'], 'set'));
    return account_email__public_page($ctx, 'reset_password.html', ...['title' => 'Choose a new password', 'token' => $token, 'needs_mfa' => attr($account, 'totp_enabled')]);
}

function account_email__reset_password($token, $request, $db = null) {
    $ctx = security__context($request, $db);
    $form = security__read_form($ctx);
    security__throttle('reset-link-ip', security__request_ip($request), 60, 15);
    if (truth(op('NotEq', method($form, 'get', 'new_password'), method($form, 'get', 'confirm_password')))) {
        throw pk_HTTPException(422, 'The new passwords do not match.');
    }
    $encoded = security__hash_password(pk_str(method($form, 'get', 'new_password', '')));
    [$record, $account] = account_email__action_token($db, $token, new Bag(['reset', 'setup'], 'set'), ...['lock' => true]);
    if (truth(attr($account, 'totp_enabled'))) {
        security__throttle('reset-factor', pk_str(attr($account, 'id')), 8, 5);
        if (truth(!truth(security__verify_factor($db, $account, pk_str(method($form, 'get', 'code', '')))))) {
            throw pk_HTTPException(403, 'Enter a fresh authenticator code or an unused recovery code.');
        }
    }
    $record->used_at = pk_utcnow();
    [$account->password_hash, $account->must_change_password] = new Bag([$encoded, false], 'list');
    [$account->email_verified_at, $account->email_verification_required] = new Bag([pk_utcnow(), false], 'list');
    notifications__invalidate_tokens($db, attr($account, 'id'));
    if (truth(((truth($_v = attr($ctx, 'user'))) ? op('Eq', attr(attr($ctx, 'user'), 'id'), attr($account, 'id')) : $_v))) {
        security__rotate($ctx, ...['phase' => 'anonymous']);
    }
    security__revoke_sessions($db, attr($account, 'id'));
    security__audit($db, $account, 'password.recovered', 'Reset their password through a single-use email link; existing two-factor settings remain in place.');
    notifications__password_notice($db, $account);
    pk_commit($db);
    return account_email__public_page($ctx, 'account_link_done.html', ...['title' => 'Password changed', 'message' => 'Your password has been changed. Sign in with your new password and your authenticator if enabled.']);
}

function account_email__verification_page($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx, ...['allow_setup' => true]);
    return ui__render($ctx, 'verify_email_request.html', ...['title' => 'Verify your email', 'verified' => pk_bool(attr($account, 'email_verified_at')), 'delivery_ready' => notifications__email_ready($db)]);
}

function account_email__resend_verification($request, $db = null) {
    $ctx = security__context($request, $db);
    $account = security__authenticated($ctx, ...['allow_setup' => true]);
    security__read_form($ctx);
    security__throttle('verify-resend', pk_str(attr($account, 'id')), 3, 15);
    if (truth(attr($account, 'email_verified_at'))) {
        return ui__redirect($ctx, '/account/verify-email', 'Your email address is already verified.');
    }
    if (truth(!truth(notifications__email_ready($db)))) {
        throw pk_HTTPException(503, 'Email delivery is unavailable. Contact an Admin for help with account access.');
    }
    notifications__account_email($db, $account);
    return ui__redirect($ctx, '/account/verify-email', 'A new verification email has been queued. Earlier verification links no longer work.');
}

function account_email__verify_page($token, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__throttle('verify-link-ip', security__request_ip($request), 60, 15);
    account_email__action_token($db, $token, new Bag(['verify'], 'set'));
    return account_email__public_page($ctx, 'verify_email_confirm.html', ...['title' => 'Confirm your email', 'token' => $token]);
}

function account_email__verify_email($token, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__read_form($ctx);
    security__throttle('verify-link-ip', security__request_ip($request), 60, 15);
    [$record, $account] = account_email__action_token($db, $token, new Bag(['verify'], 'set'), ...['lock' => true]);
    $record->used_at = pk_utcnow();
    [$account->email_verified_at, $account->email_verification_required] = new Bag([pk_utcnow(), false], 'list');
    notifications__invalidate_tokens($db, attr($account, 'id'), new Bag(['verify'], 'list'));
    security__audit($db, $account, 'email.verified', 'Confirmed ownership of their current email address.');
    pk_commit($db);
    $destination = (truth(((truth($_v = attr($ctx, 'user'))) ? ((truth($_v = op('Eq', attr(attr($ctx, 'user'), 'id'), attr($account, 'id')))) ? op('Eq', attr(attr($ctx, 'session'), 'phase'), 'authenticated') : $_v) : $_v)) ? attr(attr($ctx, 'session'), 'next_path') : '/login');
    return account_email__public_page($ctx, 'account_link_done.html', ...['title' => 'Email verified', 'message' => 'Your email address is verified. Continue to your workspace, or sign in on this device.', 'continue_path' => $destination]);
}
