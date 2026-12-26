<?php

function administration__permissions_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    return ui__render($ctx, 'permissions.html', ...['title' => 'Roles & permissions']);
}

function administration__administration($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $query = pk_select(model('User'));
    $search = method(sliceOf(method(attr($request, 'query_params'), 'get', 'q', ''), null, 100, null), 'strip');
    $role = method(attr($request, 'query_params'), 'get', 'role', '');
    $status = method(attr($request, 'query_params'), 'get', 'status', '');
    if (truth($search)) {
        $query = method($query, 'where', pk_or_(method(attr(model('User'), 'name'), 'ilike', ('%' . fmt($search, null) . '%')), method(attr(model('User'), 'email'), 'ilike', ('%' . fmt($search, null) . '%'))));
    }
    if (truth(op('In', $role, setting('security_ROLES')))) {
        $query = method($query, 'where', op('Eq', attr(model('User'), 'role'), $role));
    }
    if (truth(op('In', $status, new Bag(['active', 'disabled'], 'set')))) {
        $query = method($query, 'where', method(attr(model('User'), 'active'), 'is_', op('Eq', $status, 'active')));
    }
    $total = method($db, 'scalar', method(pk_select(pk_func_count()), 'select_from', method($query, 'subquery')));
    try {
        $page = pk_max(1, pk_min(pk_int(method(attr($request, 'query_params'), 'get', 'page', 1)), pk_max(1, op('FloorDiv', op('Add', $total, 24), 25))));
    } catch (ValueError|TypeError|JsonException|OutOfBoundsException $_error) {
        $page = 1;
    }
    $users = pk_list(method($db, 'scalars', method(method(method($query, 'order_by', method(attr(model('User'), 'created_at'), 'desc'), method(attr(model('User'), 'id'), 'desc')), 'offset', op('Mult', op('Sub', $page, 1), 25)), 'limit', 25)));
    return ui__render($ctx, 'administration.html', ...['title' => 'Administration', 'users' => $users, 'search' => $search, 'role_filter' => $role, 'status_filter' => $status, 'total' => $total, 'page' => $page, 'pages' => pk_max(1, op('FloorDiv', op('Add', $total, 24), 25))]);
}

function administration__new_user($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    return ui__render($ctx, 'user_form.html', ...['title' => 'Create user', 'target' => null]);
}

function administration__create_user($request, $db = null) {
    $ctx = security__context($request, $db);
    $admin = security__administrator($ctx);
    $form = security__read_form($ctx);
    $role = security__field($form, 'role', 10);
    if (truth(op('NotIn', $role, setting('security_ROLES')))) {
        throw pk_HTTPException(422, 'Choose Player, Game Master, or Admin.');
    }
    $account = recordOf('User', ...['name' => security__field($form, 'name', 100), 'email' => security__email_field($form), 'role' => $role, 'password_hash' => security__hash_password(pk_str(method($form, 'get', 'password', ''))), 'active' => op('Eq', method($form, 'get', 'active'), 'on'), 'must_change_password' => true, 'email_verification_required' => notifications__email_ready($db), 'totp_required' => ((truth($_v = op('Eq', $role, 'admin'))) ? $_v : op('Eq', method($form, 'get', 'totp_required'), 'on'))]);
    method($db, 'add', $account);
    security__audit($db, $admin, 'user.created', ('Created ' . fmt(attr($account, 'email'), null) . ' as ' . fmt(at(setting('security_ROLES'), $role), null) . '.'));
    method($db, 'flush');
    $emailed = notifications__account_email($db, $account, 'setup', attr($admin, 'id'));
    pk_commit($db);
    return ui__redirect($ctx, ('/administration/users/' . fmt(attr($account, 'id'), null)), (truth($emailed) ? 'Account created. A password setup email has been queued.' : 'Account created. Share the temporary password privately; the user must replace it at sign-in.'));
}

function administration__user_page($user_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $target = method($db, 'get', model('User'), $user_id);
    if (truth(!truth($target))) {
        throw pk_HTTPException(404, 'User not found.');
    }
    $counts = mapping([['characters', method($db, 'scalar', method(method(pk_select(pk_func_count()), 'select_from', model('Character')), 'where', op('Eq', attr(model('Character'), 'owner_id'), attr($target, 'id'))))], ['campaigns', method($db, 'scalar', method(method(pk_select(pk_func_count()), 'select_from', model('Campaign')), 'where', op('Eq', attr(model('Campaign'), 'owner_id'), attr($target, 'id'))))]]);
    return ui__render($ctx, 'user_form.html', ...['title' => 'Manage user', 'target' => $target, 'counts' => $counts]);
}

function administration__update_user($user_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $form = security__read_form($ctx);
    method($db, 'execute', method(method(pk_select(model('Guard')), 'where', op('Eq', attr(model('Guard'), 'id'), 1)), 'with_for_update'));
    security__reauthenticate($ctx, $form);
    security__administrator($ctx);
    $target = method($db, 'scalar', method(method(method(pk_select(model('User')), 'where', op('Eq', attr(model('User'), 'id'), $user_id)), 'with_for_update'), 'execution_options', ...['populate_existing' => true]));
    if (truth(!truth($target))) {
        throw pk_HTTPException(404, 'User not found.');
    }
    $role = security__field($form, 'role', 10);
    if (truth(op('NotIn', $role, setting('security_ROLES')))) {
        throw pk_HTTPException(422, 'Choose a valid role.');
    }
    $active = op('Eq', method($form, 'get', 'active'), 'on');
    security__protect_last_admin($db, $target, $role, $active);
    if (truth(((truth($_v = op('Eq', $role, 'player'))) ? method($db, 'scalar', method(method(pk_select(pk_func_count()), 'select_from', model('Campaign')), 'where', op('Eq', attr(model('Campaign'), 'owner_id'), attr($target, 'id')))) : $_v))) {
        throw pk_HTTPException(409, 'Transfer or delete this user\'s campaigns before changing their role to Player.');
    }
    $target->name = security__field($form, 'name', 100);
    $new_email = security__email_field($form);
    $email_changed = op('NotEq', $new_email, attr($target, 'email'));
    $target->email = $new_email;
    $target->role = $role;
    $target->active = $active;
    $target->totp_required = ((truth($_v = op('Eq', $role, 'admin'))) ? $_v : op('Eq', method($form, 'get', 'totp_required'), 'on'));
    if (truth($email_changed)) {
        $target->email_verified_at = null;
        $target->email_verification_required = notifications__email_ready($db);
        notifications__invalidate_tokens($db, attr($target, 'id'));
        notifications__account_email($db, $target, ...['actor_id' => attr(attr($ctx, 'user'), 'id')]);
    }
    if (truth(!truth($active))) {
        notifications__invalidate_tokens($db, attr($target, 'id'));
    }
    security__revoke_sessions($db, attr($target, 'id'), (truth(((truth($_v = op('Eq', attr($target, 'id'), attr(attr($ctx, 'user'), 'id')))) ? $active : $_v)) ? attr(attr($ctx, 'session'), 'token_hash') : null));
    security__audit($db, attr($ctx, 'user'), 'user.updated', ('Updated ' . fmt(attr($target, 'email'), null) . ': ' . fmt(at(setting('security_ROLES'), $role), null) . ', ' . fmt((truth($active) ? 'active' : 'disabled'), null) . '.'));
    if (truth(((truth($_v = op('Eq', attr($target, 'id'), attr(attr($ctx, 'user'), 'id')))) ? !truth($active) : $_v))) {
        pk_commit($db);
        attr($request, 'state')->clear_cookie = true;
        return pk_RedirectResponse('/login', 303);
    }
    return ui__redirect($ctx, (truth(op('NotEq', attr($target, 'id'), attr(attr($ctx, 'user'), 'id'))) ? '/administration' : '/'), 'User updated. Previous sessions have been revoked.');
}

function administration__reset_password($user_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $form = security__read_form($ctx);
    method($db, 'execute', method(method(pk_select(model('Guard')), 'where', op('Eq', attr(model('Guard'), 'id'), 1)), 'with_for_update'));
    security__reauthenticate($ctx, $form);
    security__administrator($ctx);
    $target = method($db, 'get', model('User'), $user_id);
    if (truth(!truth($target))) {
        throw pk_HTTPException(404, 'User not found.');
    }
    $target->password_hash = security__hash_password(pk_str(method($form, 'get', 'new_password', '')));
    $target->must_change_password = true;
    notifications__invalidate_tokens($db, attr($target, 'id'), new Bag(['reset', 'setup'], 'list'));
    notifications__account_email($db, $target, 'reset', attr(attr($ctx, 'user'), 'id'));
    security__revoke_sessions($db, attr($target, 'id'));
    security__audit($db, attr($ctx, 'user'), 'user.password_reset', ('Reset the password for ' . fmt(attr($target, 'email'), null) . '; their authenticator remains enabled if previously configured.'));
    if (truth(op('Eq', attr($target, 'id'), attr(attr($ctx, 'user'), 'id')))) {
        pk_commit($db);
        attr($request, 'state')->clear_cookie = true;
        return pk_RedirectResponse('/login', 303);
    }
    return ui__redirect($ctx, ('/administration/users/' . fmt($user_id, null)), 'Temporary password saved. The user must change it at sign-in.');
}

function administration__reset_totp($user_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $form = security__read_form($ctx);
    method($db, 'execute', method(method(pk_select(model('Guard')), 'where', op('Eq', attr(model('Guard'), 'id'), 1)), 'with_for_update'));
    security__reauthenticate($ctx, $form);
    security__administrator($ctx);
    $target = method($db, 'get', model('User'), $user_id);
    if (truth(!truth($target))) {
        throw pk_HTTPException(404, 'User not found.');
    }
    if (truth(op('NotEq', method(security__field($form, 'confirm_email', 190), 'lower'), attr($target, 'email')))) {
        throw pk_HTTPException(422, 'Type the target user\'s email to confirm the reset.');
    }
    $target->totp_secret = null;
    $target->pending_totp = null;
    $target->pending_totp_at = null;
    $target->totp_enabled = false;
    $target->last_totp_counter = -(1);
    $target->totp_required = true;
    method($db, 'execute', method(pk_delete(model('RecoveryCode')), 'where', op('Eq', attr(model('RecoveryCode'), 'user_id'), $user_id)));
    security__revoke_sessions($db, $user_id);
    security__audit($db, attr($ctx, 'user'), 'user.mfa_reset', ('Reset the authenticator for ' . fmt(attr($target, 'email'), null) . '; enrollment is required at next sign-in.'));
    if (truth(op('Eq', $user_id, attr(attr($ctx, 'user'), 'id')))) {
        pk_commit($db);
        attr($request, 'state')->clear_cookie = true;
        return pk_RedirectResponse('/login', 303);
    }
    return ui__redirect($ctx, ('/administration/users/' . fmt($user_id, null)), 'Authenticator reset. The user must enroll again at sign-in.');
}

function administration__delete_user($user_id, $request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $form = security__read_form($ctx);
    method($db, 'execute', method(method(pk_select(model('Guard')), 'where', op('Eq', attr(model('Guard'), 'id'), 1)), 'with_for_update'));
    security__reauthenticate($ctx, $form);
    security__administrator($ctx);
    $target = method($db, 'get', model('User'), $user_id);
    if (truth(!truth($target))) {
        throw pk_HTTPException(404, 'User not found.');
    }
    security__protect_last_admin($db, $target, ...['deleting' => true]);
    if (truth(op('NotEq', method(security__field($form, 'confirm_email', 190), 'lower'), attr($target, 'email')))) {
        throw pk_HTTPException(422, 'Type the target user\'s email to confirm deletion.');
    }
    $own = op('Eq', attr($target, 'id'), attr(attr($ctx, 'user'), 'id'));
    security__audit($db, (truth($own) ? null : attr($ctx, 'user')), 'user.deleted', ('Admin ' . fmt(attr(attr($ctx, 'user'), 'name'), null) . ' deleted ' . fmt(attr($target, 'email'), null) . ', their owned characters, and owned campaigns.'));
    foreach (seq(method($db, 'scalars', method(method(method(pk_select(model('Campaign')), 'where', op('Eq', attr(model('Campaign'), 'owner_id'), attr($target, 'id'))), 'order_by', attr(model('Campaign'), 'id')), 'with_for_update'))) as $campaign) {
        advancement__remove_campaign_characters($db, $campaign);
    }
    method($db, 'delete', $target);
    if (truth($own)) {
        pk_commit($db);
        attr($request, 'state')->clear_cookie = true;
        return pk_RedirectResponse('/login', 303);
    }
    return ui__redirect($ctx, '/administration', 'User permanently deleted.');
}

function administration__audit_page($request, $db = null) {
    $ctx = security__context($request, $db);
    security__administrator($ctx);
    $events = method(method($db, 'execute', method(method(method(pk_select(model('AuditEvent'), attr(model('User'), 'name')), 'outerjoin', model('User'), op('Eq', attr(model('User'), 'id'), attr(model('AuditEvent'), 'actor_id'))), 'order_by', method(attr(model('AuditEvent'), 'id'), 'desc')), 'limit', 100)), 'all');
    return ui__render($ctx, 'audit.html', ...['title' => 'Activity log', 'events' => $events]);
}
