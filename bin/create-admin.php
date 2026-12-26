<?php
require dirname(__DIR__).'/bootstrap.php';
if($argc!==3)exit("Usage: php bin/create-admin.php EMAIL 'Display name'\n");
$email=strtolower(pk_validate_email($argv[1])->normalized);
$name=trim($argv[2]);
if($name===''||mb_strlen($name)>100)exit("Enter a name of 1 to 100 characters.\n");
$password=pk_secrets_token_urlsafe(24);
$db=new Database;
$db->add(recordOf('User',name:$name,email:$email,password_hash:security__hash_password($password),role:'admin',must_change_password:true,totp_required:true));
security__audit($db,null,"local.admin_created","Server operator created Admin $email.");
$db->commit();
echo "Temporary password (change at login): $password\n";
