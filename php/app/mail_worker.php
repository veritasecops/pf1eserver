<?php

function mail_worker__discard_reason($db, $delivery, $item) {
    if (truth(op('In', attr($delivery, 'purpose'), new Bag(['verify', 'reset', 'setup'], 'set')))) {
        $token = (truth(attr($item, 'token_hash')) ? method($db, 'get', model('AccountToken'), attr($item, 'token_hash')) : null);
        $user = (truth($token) ? method($db, 'get', model('User'), attr($token, 'user_id')) : null);
        if (truth(((truth($_v = !truth($token))) ? $_v : ((truth($_v = attr($token, 'used_at'))) ? $_v : ((truth($_v = op('LtE', attr($token, 'expires_at'), pk_utcnow()))) ? $_v : ((truth($_v = !truth($user))) ? $_v : ((truth($_v = !truth(attr($user, 'active')))) ? $_v : op('NotEq', attr($user, 'email'), attr($token, 'email'))))))))) {
            return 'The account link expired or is no longer valid; this email was not sent.';
        }
        if (truth(((truth($_v = op('NotEq', attr($token, 'purpose'), 'verify'))) ? op('NotEq', attr($token, 'password_digest'), security__digest(attr($user, 'password_hash'))) : $_v))) {
            return 'The password changed after this link was created; this email was not sent.';
        }
    } else {
        if (truth(op('Eq', attr($delivery, 'purpose'), 'invitation'))) {
            $invite = (truth(attr($item, 'invitation_id')) ? method($db, 'get', model('Invitation'), attr($item, 'invitation_id')) : null);
            if (truth(((truth($_v = !truth($invite))) ? $_v : ((truth($_v = attr($invite, 'revoked'))) ? $_v : ((truth($_v = attr($invite, 'accepted_at'))) ? $_v : op('LtE', attr($invite, 'expires_at'), pk_utcnow())))))) {
                return 'The invitation is no longer valid; this email was not sent.';
            }
        }
    }
    return null;
}
