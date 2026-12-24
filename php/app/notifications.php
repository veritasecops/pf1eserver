<?php

function notifications__normalize_base_url($value) {
    $value = trim($value);
    if ($value === '') return '';
    $url = parse_url($value);
    $path = $url['path'] ?? '';
    if (!$url || !in_array(strtolower($url['scheme'] ?? ''), ['http','https'], true)
        || empty($url['host']) || isset($url['user']) || isset($url['pass'])
        || isset($url['query']) || isset($url['fragment']) || ($url['port'] ?? 1) < 1
        || preg_match('/[\x00-\x20\x7f]/', $value)
        || !in_array($path, ['', '/', PATHKEEPER_MOUNT, PATHKEEPER_MOUNT.'/'], true)) {
        throw new HttpFailure(422, 'Enter an HTTP or HTTPS site URL, optionally ending in /pathkeeper.');
    }
    $host = $url['host'];
    if (!filter_var(trim($host, '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $host = idn_to_ascii($host);
        if (!$host || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new HttpFailure(422, 'Enter a valid site hostname.');
        }
    }
    $origin = strtolower($url['scheme'].'://'.$host).(isset($url['port']) ? ':'.$url['port'] : '');
    $result = $origin.(rtrim($path, '/') ?: sitePrefix());
    if (strlen($result) > 300) throw new HttpFailure(422, 'The site URL exceeds 300 characters.');
    return $result;
}

function notifications__email_ready($db) {
    $config = method($db, 'get', model('EmailConfiguration'), 1);
    return pk_bool(((truth($_v = $config)) ? ((truth($_v = attr($config, 'enabled'))) ? attr($config, 'public_base_url') : $_v) : $_v));
}

function notifications__application_link($db, $path) {
    $config = method($db, 'get', model('EmailConfiguration'), 1);
    if (!$config?->public_base_url) return siteUrl($path);
    return notifications__normalize_base_url($config->public_base_url).$path;
}

function notifications__invalidate_tokens($db, $user_id, $purposes = null) {
    $query = method(pk_update(model('AccountToken')), 'where', op('Eq', attr(model('AccountToken'), 'user_id'), $user_id), method(attr(model('AccountToken'), 'used_at'), 'is_', null));
    if (truth($purposes)) {
        $query = method($query, 'where', method(attr(model('AccountToken'), 'purpose'), 'in_', $purposes));
    }
    method($db, 'execute', method($query, 'values', ...['used_at' => pk_utcnow()]));
}

function notifications__enqueue($db, $recipient, $purpose, $subject, $text, $actor_id = null, $token_hash = null, $invitation_id = null) {
    $config = method($db, 'get', model('EmailConfiguration'), 1);
    if (truth(!truth(notifications__email_ready($db)))) {
        return false;
    }
    $delivery = recordOf('EmailDelivery', ...['actor_id' => $actor_id, 'recipient' => $recipient, 'provider' => attr($config, 'provider'), 'configuration_version' => attr($config, 'version'), 'purpose' => $purpose, 'status' => 'queued', 'detail' => 'Queued for the email worker.']);
    method($db, 'add', $delivery);
    method($db, 'flush');
    method($db, 'add', recordOf('EmailOutbox', ...['delivery_id' => attr($delivery, 'id'), 'subject' => $subject, 'encrypted_body' => security__encrypt($text), 'token_hash' => $token_hash, 'invitation_id' => $invitation_id]));
    return true;
}

function notifications__account_email($db, $account, $purpose = 'verify', $actor_id = null) {
    if (truth(((truth($_v = !truth(attr($account, 'active')))) ? $_v : !truth(notifications__email_ready($db))))) {
        return false;
    }
    $account = method($db, 'scalar', method(method(method(pk_select(model('User')), 'where', op('Eq', attr(model('User'), 'id'), attr($account, 'id'))), 'with_for_update'), 'execution_options', ...['populate_existing' => true]));
    notifications__invalidate_tokens($db, attr($account, 'id'), (truth(op('Eq', $purpose, 'verify')) ? new Bag(['verify'], 'list') : new Bag(['reset', 'setup'], 'list')));
    $token = pk_secrets_token_urlsafe(32);
    $hours = (truth(op('Eq', $purpose, 'reset')) ? 1 : 24);
    $record = recordOf('AccountToken', ...['token_hash' => security__digest($token), 'user_id' => attr($account, 'id'), 'email' => attr($account, 'email'), 'purpose' => $purpose, 'password_digest' => security__digest(attr($account, 'password_hash')), 'expires_at' => op('Add', pk_utcnow(), pk_timedelta(...['hours' => $hours]))]);
    method($db, 'add', $record);
    method($db, 'flush');
    if (truth(op('Eq', $purpose, 'verify'))) {
        $subject = 'Welcome to Pathkeeper. Verify your email';
        $action = 'Confirm your email address to finish setting up your account';
        $path = ('/verify-email/' . fmt($token, null));
    } else {
        if (truth(op('Eq', $purpose, 'setup'))) {
            $subject = 'Your Pathkeeper account is ready';
            $action = 'Choose your own password and confirm your email address';
            $path = ('/reset-password/' . fmt($token, null));
        } else {
            $subject = 'Reset your Pathkeeper password';
            $action = 'Reset your password';
            $path = ('/reset-password/' . fmt($token, null));
        }
    }
    $text = ('Hello ' . fmt(attr($account, 'name'), null) . ',

' . fmt($action, null) . ':

' . fmt(notifications__application_link($db, $path), null) . '

This link expires in ' . fmt($hours, null) . ' hour' . fmt((truth(op('NotEq', $hours, 1)) ? 's' : ''), null) . ' and can be used once.
Your authenticator remains required if already enabled.

If you did not expect this message, ignore it or contact your instance administrator.
');
    return notifications__enqueue($db, attr($account, 'email'), $purpose, $subject, $text, $actor_id, ...['token_hash' => attr($record, 'token_hash')]);
}

function notifications__password_notice($db, $account) {
    return notifications__enqueue($db, attr($account, 'email'), 'password_changed', 'Your Pathkeeper password changed', 'Your Pathkeeper password was changed and previous sessions were signed out.

If you did not make this change, contact your instance administrator immediately.
Your authenticator settings have not been removed.
', attr($account, 'id'));
}

function notifications__invitation_email($db, $invitation, $campaign, $token, $actor) {
    return notifications__enqueue($db, attr($invitation, 'email'), 'invitation', 'Pathkeeper campaign invitation', (fmt(attr($actor, 'name'), null) . ' invited you to ' . fmt(attr($campaign, 'name'), null) . '.

Open this link to sign in or create a Player account, then accept the invitation:

' . fmt(notifications__application_link($db, op('Add', '/join/', $token)), null) . '

Use the account email ' . fmt(attr($invitation, 'email'), null) . '. This invitation expires in seven days and can be used once.
'), attr($actor, 'id'), ...['invitation_id' => attr($invitation, 'id')]);
}
