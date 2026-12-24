<?php
function security__hash_password($value) {
    if (mb_strlen($value)<12 || mb_strlen($value)>128) {
        throw new HttpFailure(422,'Use a password between 12 and 128 characters.');
    }
    return pk_PASSWORDS_hash($value);
}

function security__new_session($request, $db, $user=null, $phase='anonymous', $mfa=false, $next_path='/') {
    $token=pk_secrets_token_urlsafe(32);
    $lifetime=$phase==='mfa' ? 300 : ($user ? pk_settings()->session_hours*3600 : 3600);
    $record=recordOf('WebSession',token_hash:security__digest($token),user_id:$user?->id,
        csrf:pk_secrets_token_urlsafe(32),phase:$phase,mfa_verified:$mfa,
        expires_at:pk_utcnow()+$lifetime,next_path:$next_path);
    $db->add($record);
    $db->flush();
    $request->state->issue_cookie=$token;
    $request->state->cookie_lifetime=$lifetime;
    return $record;
}

function security__context($request,$db) {
    if (isset($request->state->context)) return $request->state->context;
    $raw=$request->cookies['pathkeeper_php'];
    $session=is_string($raw)&&$raw!=='' ? $db->get(model('WebSession'),security__digest($raw)) : null;
    $now=pk_utcnow();
    $account=$session?->user_id ? $db->get(model('User'),$session->user_id) : null;
    if ($session && ($session->expires_at<=$now || $session->last_seen<$now-60*pk_settings()->idle_minutes ||
        ($session->user_id && !$account?->active))) {
        $db->delete($session);
        $session=$account=null;
    }
    if (!$session) {
        $db->execute(pk_delete(model('WebSession'))->where(op('Lt',model('WebSession')->expires_at,$now)));
        $session=security__new_session($request,$db);
        $db->commit();
    } elseif ($session->last_seen<$now-120) {
        $session->last_seen=$now;
        $db->commit();
    }
    return $request->state->context=pk_Context($request,$db,$session,$account);
}

function security__rotate($ctx,$user=null,$phase='authenticated',$mfa=false) {
    $next=$ctx->session->next_path;
    $ctx->db->delete($ctx->session);
    $ctx->session=security__new_session($ctx->request,$ctx->db,$user,$phase,$mfa,$next);
    $ctx->user=$user;
}

function security__authenticated($ctx,$allow_setup=false) {
    $user=$ctx->user;
    if (!$user || $ctx->session->phase!=='authenticated') throw new GoToPage('/login');
    if ($user->totp_enabled && !$ctx->session->mfa_verified) {
        $ctx->db->delete($ctx->session);
        $ctx->db->commit();
        $ctx->request->state->clear_cookie=true;
        throw new GoToPage('/login');
    }
    if (!$allow_setup) {
        if ($user->must_change_password) throw new GoToPage('/account/password');
        if (($user->totp_required || $user->role==='admin') && !$user->totp_enabled) throw new GoToPage('/account/security');
        if ($user->email_verification_required && !$user->email_verified_at) throw new GoToPage('/account/verify-email');
    }
    return $user;
}

function security__administrator($ctx) {
    $user=security__authenticated($ctx);
    if ($user->role!=='admin') throw new HttpFailure(403,'Only an Admin can open Administration.');
    return $user;
}

function security__read_form($ctx,$max_fields=80,$max_files=0) {
    $form=$ctx->request->form($max_files,$max_fields,65536);
    security__verify_csrf($ctx,$form);
    return $form;
}

function security__verify_csrf($ctx,$form) {
    if (!is_string($form['csrf']) || !hash_equals($ctx->session->csrf,$form['csrf'])) {
        throw new HttpFailure(403,'Your session changed. Reload the form and try again.');
    }
}

function security__field($form,$key,$max_length=150,$required=true) {
    $value=method($form,'get',$key,'');
    $label=ucfirst(str_replace('_',' ',$key));
    if (!is_string($value)) throw new HttpFailure(422,"Enter a valid $label.");
    $value=trim($value);
    if ($required && $value==='') throw new HttpFailure(422,"$label is required.");
    if (mb_strlen($value)>$max_length) throw new HttpFailure(422,"$label must be $max_length characters or fewer.");
    return $value;
}

function security__email_field($form) {
    try { return pk_validate_email(strtolower(security__field($form,'email',190)))->normalized; }
    catch (ValueError) { throw new HttpFailure(422,'Enter a valid email address.'); }
}

function security__integer($form,$key,$minimum,$maximum) {
    try { $value=pk_int(method($form,'get',$key,'')); }
    catch (ValueError|TypeError) { throw new HttpFailure(422,"$key must be a whole number."); }
    if ($value<$minimum || $value>$maximum) throw new HttpFailure(422,"$key must be between $minimum and $maximum.");
    return $value;
}

function security__flash($ctx,$message,$kind='success') {
    $ctx->session->flash=new Bag(compact('message','kind'));
}

function security__audit($db,$actor,$event,$detail) {
    $db->add(recordOf('AuditEvent',actor_id:$actor?->id,event:$event,detail:mb_substr($detail,0,500)));
}

function security__request_ip($request) { return $request->client->host??'unknown'; }

// Caller holds the user row lock until the accepted counter or recovery code is consumed.
function security__verify_factor($db,$account,$supplied) {
    $supplied=trim($supplied);
    if ($account->totp_enabled && $account->totp_secret && preg_match('/^[0-9]{6}$/D',$supplied)) {
        $totp=pk_pyotp_TOTP(security__decrypt($account->totp_secret));
        $counter=intdiv(time(),30);
        foreach ([$counter,$counter-1,$counter+1] as $candidate) {
            if ($candidate>$account->last_totp_counter && hash_equals($totp->at($candidate*30),$supplied)) {
                $account->last_totp_counter=$candidate;
                return true;
            }
        }
    }
    $normalized=strtolower(preg_replace('/[\s-]/','',$supplied));
    if (!preg_match('/^[a-f0-9]{20}$/D',$normalized)) return false;
    $codes=model('RecoveryCode');
    $code=$db->scalar(pk_select($codes)->where(op('Eq',$codes->user_id,$account->id),
        op('Eq',$codes->code_hash,security__digest($normalized)))->with_for_update());
    if (!$code) return false;
    $db->delete($code);
    return true;
}

function security__make_recovery_codes($db,$user_id) {
    $db->execute(pk_delete(model('RecoveryCode'))->where(op('Eq',model('RecoveryCode')->user_id,$user_id)));
    $codes=pk_list();
    for ($i=0;$i<10;$i++) {
        $raw=pk_secrets_token_hex(10);
        $codes[]=implode('-',str_split($raw,5));
        $db->add(recordOf('RecoveryCode',user_id:$user_id,code_hash:security__digest($raw)));
    }
    return $codes;
}

function security__reauthenticate($ctx,$form) {
    security__throttle('reauth',(string)$ctx->user->id,8,5);
    $user=$ctx->db->get(model('User'),$ctx->user->id,true);
    if (!$user?->active) throw new HttpFailure(403,'This account is no longer available.');
    if (!security__password_ok($form['current_password']??'',$user->password_hash)) {
        throw new HttpFailure(403,'Your current password is incorrect.');
    }
    if ($user->totp_enabled && !security__verify_factor($ctx->db,$user,$form['code']??'')) {
        throw new HttpFailure(403,'Enter a fresh authenticator code or an unused recovery code.');
    }
    return $user;
}

function security__revoke_sessions($db,$user_id,$except_hash=null) {
    $sessions=model('WebSession');
    $query=pk_delete($sessions)->where(op('Eq',$sessions->user_id,$user_id));
    if ($except_hash) $query=$query->where(op('NotEq',$sessions->token_hash,$except_hash));
    $db->execute($query);
}

function security__protect_last_admin($db,$target,$new_role=null,$new_active=null,$deleting=false) {
    $db->get(model('Guard'),1,true);
    $admins=$db->run("SELECT id FROM users WHERE role='admin' AND active=1 FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
    if ($target->role==='admin' && $target->active && ($deleting || $new_role!=='admin' || !$new_active) && count($admins)<=1) {
        throw new HttpFailure(409,'Keep at least one active Admin account.');
    }
}

function security__can_manage_campaign($account,$campaign) {
    return $account->role==='admin' || ($account->role==='gm' && $campaign->owner_id===$account->id);
}
function security__is_member($db,$account,$campaign) {
    return $account->role==='admin' || $campaign->owner_id===$account->id ||
        $db->get(model('Membership'),pk_list([$campaign->id,$account->id]))!==null;
}
function security__get_campaign($ctx,$campaign_id,$manage=false,$lock=false) {
    $user=security__authenticated($ctx);
    $campaign=$ctx->db->get(model('Campaign'),$campaign_id,$lock,$lock);
    if (!$campaign || !security__is_member($ctx->db,$user,$campaign)) throw new HttpFailure(404,'Campaign not found.');
    if ($manage && !security__can_manage_campaign($user,$campaign)) {
        throw new HttpFailure(403,"Only the campaign's Game Master or an Admin can change it.");
    }
    return $campaign;
}
function security__can_delete_character($account,$character) {
    return $account->role==='admin' || $character->owner_id===$account->id;
}
function security__can_manage_character($db,$account,$character) {
    if ($character->is_npc) {
        $campaign=$db->get(model('Campaign'),$character->campaign_id);
        return $campaign && security__can_manage_campaign($account,$campaign);
    }
    if (security__can_delete_character($account,$character)) return true;
    if ($account->role!=='gm' || !$character->campaign_id) return false;
    $campaign=$db->get(model('Campaign'),$character->campaign_id);
    return $campaign && $campaign->owner_id===$account->id &&
        ($character->owner_id===$campaign->owner_id ||
         $db->get(model('Membership'),pk_list([$campaign->id,$character->owner_id]))!==null);
}
function security__get_character($ctx,$character_id) {
    $user=security__authenticated($ctx);
    $character=$ctx->db->get(model('Character'),$character_id);
    if (!$character || !security__can_manage_character($ctx->db,$user,$character)) throw new HttpFailure(404,'Character not found.');
    return $character;
}
