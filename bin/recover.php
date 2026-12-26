<?php
require dirname(__DIR__).'/bootstrap.php';
if($argc!==3||!in_array($argv[1],['reset-password','reset-totp'],true)){
    fwrite(STDERR,"Usage: php bin/recover.php reset-password|reset-totp EMAIL\n");exit(1);
}
$email=strtolower(pk_validate_email($argv[2])->normalized);
echo "Type $email to confirm $argv[1]: ";
if(trim((string)fgets(STDIN))!==$email)exit("Cancelled.\n");
$db=new Database;
$user=$db->scalar(pk_select(model('User'))->where(op('Eq',model('User')->email,$email))->with_for_update());
if(!$user)exit("Account not found.\n");
if($argv[1]==='reset-password'){
    $pass=pk_secrets_token_urlsafe(24);
    $user->password_hash=security__hash_password($pass);
    $user->must_change_password=true;
    notifications__invalidate_tokens($db,$user->id);
    security__audit($db,null,'local.password_reset',"Server operator reset password for $email.");
}else{
    $user->totp_enabled=false;$user->totp_required=true;
    $user->totp_secret=$user->pending_totp=$user->pending_totp_at=null;
    $user->last_totp_counter=-1;
    $db->execute(pk_delete(model('RecoveryCode'))->where(op('Eq',model('RecoveryCode')->user_id,$user->id)));
    security__audit($db,null,'local.mfa_reset',"Server operator reset authenticator for $email.");
}
security__revoke_sessions($db,$user->id);
$db->commit();
echo isset($pass)?"Temporary password: $pass\n":"Authenticator enrollment required at next sign-in.\n";
