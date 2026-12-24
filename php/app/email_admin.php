<?php

function email_admin__configuration($db) {
    $record = method($db, 'get', model('EmailConfiguration'), 1);
    if (truth(!truth($record))) {
        throw pk_HTTPException(503, 'Email configuration is not initialized. Ask the server operator to run the documented migration.');
    }
    return $record;
}

function email_admin__public_values($record) {
    return (function() use (&$record) { $_out = new Bag([], 'map'); foreach (seq(setting('email_admin_PUBLIC_FIELDS')) as $name) { $_out[$name] = pk_getattr($record, $name); } return $_out; })();
}

function email_admin__email_address($value, $required = false) {
    if (truth(((truth($_v = !truth($value))) ? !truth($required) : $_v))) {
        return '';
    }
    try {
        $address = attr(pk_validate_email($value, ...['check_deliverability' => false, 'allow_smtputf8' => false]), 'ascii_email');
        if (truth(op('Gt', pk_len($address), 190))) {
            throw new ValueError();
        }
        return method($address, 'lower');
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        throw pk_HTTPException(422, 'Enter a valid sender, reply-to, or recipient email address.');
    }
}

function email_admin__valid_host($value) {
    if (truth(!truth($value))) {
        return '';
    }
    try {
        return pk_str(pk_ipaddress_ip_address($value));
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
    }
    try {
        $value = method(method(method($value, 'encode', 'idna'), 'decode', 'ascii'), 'lower');
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        throw pk_HTTPException(422, 'Enter a relay hostname or IP address, without a URL or port.');
    }
    if (truth(((truth($_v = op('Gt', pk_len($value), 253))) ? $_v : !truth(pk_all((function() use (&$value) { $_out = new Bag([], 'list'); foreach (seq(method(method($value, 'rstrip', '.'), 'split', '.')) as $part) { $_out[] = pk_re_fullmatch('[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?', $part); } return $_out; })()))))) {
        throw pk_HTTPException(422, 'Enter a relay hostname or IP address, without a URL or port.');
    }
    return $value;
}

function email_admin__validate_settings($form, $record) {
    $values = mapping([['enabled', op('Eq', method($form, 'get', 'enabled'), 'on')], ['provider', security__field($form, 'provider', 10)], ['public_base_url', notifications__normalize_base_url(security__field($form, 'public_base_url', 300, false))], ['sender_name', security__field($form, 'sender_name', 100)], ['sender_email', email_admin__email_address(security__field($form, 'sender_email', 190, false))], ['reply_to', email_admin__email_address(security__field($form, 'reply_to', 190, false))], ['smtp_host', email_admin__valid_host(security__field($form, 'smtp_host', 253, false))], ['smtp_port', security__integer($form, 'smtp_port', 1, 65535)], ['smtp_security', security__field($form, 'smtp_security', 10)], ['smtp_username', security__field($form, 'smtp_username', 254, false)]]);
    if (truth(((truth($_v = op('NotIn', at($values, 'provider'), new Bag(['brevo', 'smtp'], 'set')))) ? $_v : op('NotIn', at($values, 'smtp_security'), new Bag(['starttls', 'ssl', 'none'], 'set'))))) {
        throw pk_HTTPException(422, 'Choose a supported provider and SMTP connection security.');
    }
    if (truth(pk_any((function() use (&$values) { $_out = new Bag([], 'list'); foreach (seq(new Bag(['sender_name', 'smtp_username'], 'list')) as $key) { foreach (seq(at($values, $key)) as $char) { $_out[] = ((truth($_v = op('Lt', pk_ord($char), 32))) ? $_v : op('Eq', pk_ord($char), 127)); } } return $_out; })()))) {
        throw pk_HTTPException(422, 'Sender name and SMTP username must not contain control characters.');
    }
    $secrets = mapping([]);
    foreach (seq(new Bag([new Bag(['brevo_key', attr($record, 'brevo_key'), 4096], 'list'), new Bag(['smtp_password', attr($record, 'smtp_password'), 1024], 'list')], 'list')) as [$name, $existing, $maximum]) {
        $value = method($form, 'get', $name, '');
        if (truth(((truth($_v = !truth(pk_isinstance($value, 'str')))) ? $_v : ((truth($_v = op('Gt', pk_len($value), $maximum))) ? $_v : op('In', '' . chr(0) . '', $value))))) {
            throw pk_HTTPException(422, 'The supplied provider credential is invalid or too long.');
        }
        $clear = op('Eq', method($form, 'get', ('clear_' . fmt($name, null))), 'on');
        if (truth(((truth($_v = $value)) ? $clear : $_v))) {
            throw pk_HTTPException(422, 'Choose either replacing or removing a saved credential.');
        }
        if (truth(((truth($_v = op('Eq', $name, 'brevo_key'))) ? ((truth($_v = $value)) ? !truth(pk_re_fullmatch('[!-~]+', $value)) : $_v) : $_v))) {
            throw pk_HTTPException(422, 'The Brevo API key must contain visible ASCII characters without spaces.');
        }
        $secrets[$name] = (truth($value) ? security__encrypt($value) : (truth($clear) ? null : $existing));
    }
    if (truth(at($values, 'enabled'))) {
        if (truth(!truth(at($values, 'public_base_url')))) {
            throw pk_HTTPException(422, 'Set the Application Base URL before enabling email delivery.');
        }
        if (truth(!truth(at($values, 'sender_email')))) {
            throw pk_HTTPException(422, 'A sender email is required to enable delivery.');
        }
        if (truth(((truth($_v = op('Eq', at($values, 'provider'), 'brevo'))) ? !truth(at($secrets, 'brevo_key')) : $_v))) {
            throw pk_HTTPException(422, 'Save a Brevo API key before enabling Brevo delivery.');
        }
        if (truth(op('Eq', at($values, 'provider'), 'smtp'))) {
            if (truth(!truth(at($values, 'smtp_host')))) {
                throw pk_HTTPException(422, 'Save an SMTP relay host before enabling SMTP delivery.');
            }
            if (truth(((truth($_v = at($values, 'smtp_username'))) ? !truth(at($secrets, 'smtp_password')) : $_v))) {
                throw pk_HTTPException(422, 'Enter the SMTP password or relay key for this username.');
            }
            if (truth(((truth($_v = at($values, 'smtp_username'))) ? op('Eq', at($values, 'smtp_security'), 'none') : $_v))) {
                throw pk_HTTPException(422, 'Select STARTTLS or TLS before using SMTP authentication.');
            }
        }
    }
    return new Bag([$values, $secrets], 'list');
}

function email_admin__page($ctx, $record, $error = null, $values = null, $status = 200, $notice = null) {
    $deliveries = pk_list(method(attr($ctx, 'db'), 'scalars', method(method(pk_select(model('EmailDelivery')), 'order_by', method(attr(model('EmailDelivery'), 'id'), 'desc')), 'limit', 25)));
    $response = ui__render($ctx, 'email_configuration.html', ...['title' => 'Email Configuration', 'config' => ((truth($_v = $values)) ? $_v : email_admin__public_values($record)), 'has_brevo_key' => pk_bool(attr($record, 'brevo_key')), 'has_smtp_password' => pk_bool(attr($record, 'smtp_password')), 'deliveries' => $deliveries, 'updated_at' => attr($record, 'updated_at'), 'error' => $error, 'notice' => $notice]);
    $response->status_code = $status;
    return $response;
}

function email_admin__email_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    return email_admin__page($ctx, email_admin__configuration($db));
}

function email_admin__save_configuration($request, $db = null) {
    $ctx = security__context($request, $db);
    $admin = security__administrator($ctx);
    $form = security__read_form($ctx);
    $record = email_admin__configuration($db);
    if (truth(op('NotEq', security__integer($form, 'version', 1, 2147483647), attr($record, 'version')))) {
        throw pk_HTTPException(409, 'Email settings changed in another window. Reload before saving.');
    }
    try {
        [$values, $secrets] = email_admin__validate_settings($form, $record);
    } catch (HttpFailure $error) {
        $safe = (function() use (&$form) { $_out = new Bag([], 'map'); foreach (seq(setting('email_admin_PUBLIC_FIELDS')) as $name) { $_out[$name] = sliceOf(pk_str(method($form, 'get', $name, '')), null, 300, null); } return $_out; })();
        $safe['enabled'] = op('Eq', method($form, 'get', 'enabled'), 'on');
        return email_admin__page($ctx, $record, attr($error, 'detail'), $safe, attr($error, 'status_code'));
    }
    security__reauthenticate($ctx, $form);
    security__administrator($ctx);
    foreach (seq(method(mapping([$values, $secrets]), 'items')) as [$name, $value]) {
        pk_setattr($record, $name, $value);
    }
    $record->updated_by = attr($admin, 'id');
    $record->updated_at = pk_utcnow();
    security__audit($db, $admin, 'email.configuration_updated', ('Email delivery ' . fmt((truth(attr($record, 'enabled')) ? 'enabled' : 'disabled'), null) . ' using ' . fmt(attr($record, 'provider'), null) . '. Provider credentials are hidden.'));
    return ui__redirect($ctx, '/administration/email', 'Email settings saved. Use Send test email to check the saved configuration.');
}

function email_admin__test_email($request, $db = null) {
    $ctx = security__context($request, $db);
    $admin = security__administrator($ctx);
    $form = security__read_form($ctx);
    security__throttle('email-test', pk_str(attr($admin, 'id')), 5, 15);
    $recipient = email_admin__email_address(security__field($form, 'recipient', 190), ...['required' => true]);
    $record = email_admin__configuration($db);
    if (truth(op('NotEq', security__integer($form, 'version', 1, 2147483647), attr($record, 'version')))) {
        throw pk_HTTPException(409, 'Email settings changed. Reload before sending a test.');
    }
    if (truth(!truth(attr($record, 'enabled')))) {
        return email_admin__page($ctx, $record, 'Enable and save email delivery before sending a test.', ...['status' => 422]);
    }
    $snapshot = pk_DeliverySettings_from_record($record);
    $delivery = recordOf('EmailDelivery', ...['actor_id' => attr($admin, 'id'), 'recipient' => $recipient, 'provider' => attr($record, 'provider'), 'configuration_version' => attr($record, 'version'), 'purpose' => 'test', 'status' => 'pending', 'detail' => 'Sending once. If this stays pending, check provider activity before resending.']);
    method($db, 'add', $delivery);
    pk_commit($db);
    $result = pk_send_email($snapshot, $recipient, 'Pathkeeper email configuration test', 'This test email was requested by an Admin in Pathkeeper.

If you received this message, your saved email configuration reached this inbox.
No account password or authenticator information is included.
');
    [$delivery->status, $delivery->detail, $delivery->message_id] = new Bag([attr($result, 'status'), attr($result, 'detail'), attr($result, 'message_id')], 'list');
    $delivery->completed_at = pk_utcnow();
    security__audit($db, $admin, op('Add', 'email.test_', attr($result, 'status')), ('Test via ' . fmt(attr($delivery, 'provider'), null) . ': ' . fmt(attr($result, 'detail'), null)));
    pk_commit($db);
    return email_admin__page($ctx, email_admin__configuration($db), ...['error' => (truth(op('Eq', attr($result, 'status'), 'accepted')) ? null : attr($result, 'detail')), 'notice' => (truth(op('Eq', attr($result, 'status'), 'accepted')) ? attr($result, 'detail') : null)]);
}
