<?php
function pk_settings(){
    static $cfg;
    if(!$cfg){
        $cfg=(object)(require __DIR__.'/config.php');
        if(strlen(base64_decode($cfg->key,true)?:'')!==32)throw new LogicException('Missing instance key');
    }
    return $cfg;
}
function pk_Context($request,$db,$session,$user){return (object)compact('request','db','session','user');}
function pk_secrets_token_urlsafe($n){return rtrim(strtr(base64_encode(random_bytes($n)),'+/','-_'),'=');}
function pk_secrets_token_hex($n){return bin2hex(random_bytes($n));}
function pk_secrets_randbelow($n){return random_int(0,$n-1);}
function security__digest($v){return hash('sha256',$v);}
function pk_hmac_compare_digest($x,$y){return hash_equals($x,$y);}
const HASH_OPTIONS=['memory_cost'=>65536,'time_cost'=>3,'threads'=>2];
function pk_PASSWORDS_hash($s){return password_hash($s,PASSWORD_ARGON2ID,HASH_OPTIONS);}
function pk_PASSWORDS_check_needs_rehash($s){return password_needs_rehash($s,PASSWORD_ARGON2ID,HASH_OPTIONS);}
function security__password_ok($password,$encoded){
    if($encoded==='DUMMY_HASH'){pk_PASSWORDS_hash($password);return false;}
    return password_verify($password,$encoded);
}
function security__encrypt($s){
    $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce.sodium_crypto_secretbox($s,$nonce,base64_decode(pk_settings()->key)));
}
function security__decrypt($s){
    $v=base64_decode($s,true);
    if(!$v||strlen($v)<40)throw new ValueError('Invalid stored secret');
    $result=sodium_crypto_secretbox_open(substr($v,24),substr($v,0,24),base64_decode(pk_settings()->key));
    if($result===false)throw new ValueError('Invalid instance key');
    return $result;
}
function pk_validate_email($s,...$options){
    if(!filter_var($s,FILTER_VALIDATE_EMAIL)||strlen($s)>190)throw new ValueError();
    return (object)['normalized'=>$s,'ascii_email'=>$s];
}
function pk_ipaddress_ip_address($s){return filter_var($s,FILTER_VALIDATE_IP)?:throw new ValueError();}
function pk_ipaddress_IPv6Address($s){return filter_var($s,FILTER_VALIDATE_IP,FILTER_FLAG_IPV6)?:throw new ValueError();}
function pk_available_timezones(){return pk_list(DateTimeZone::listIdentifiers());}
function pk_ZoneInfo($s){if(!in_array($s,DateTimeZone::listIdentifiers(),true))throw new ValueError();}
function security__throttle($scope,$identifier,$maximum=10,$minutes=15){
    $id=security__digest("$scope:$identifier");
    $pdo=connectDb();
    $cut=gmdate('Y-m-d H:i:s',time()-60*$minutes);
    $pdo->prepare('INSERT INTO rate_limits(bucket,attempts,window_start) VALUES(?,1,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE attempts=IF(window_start<?,1,attempts+1),window_start=IF(window_start<?,UTC_TIMESTAMP(),window_start)')->execute([$id,$cut,$cut]);
    $select=$pdo->prepare('SELECT attempts FROM rate_limits WHERE bucket=?');
    $select->execute([$id]);
    if($select->fetchColumn()>$maximum)throw new HttpFailure(429,"Too many attempts. Try again in $minutes minutes.");
}
const BASE32_CHARS='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
function pk_pyotp_random_base32(){
    $s='';for($i=0;$i<32;$i++)$s.=BASE32_CHARS[random_int(0,31)];return $s;
}
class Authenticator{
    public $interval=30;
    function __construct(private $secret){}
    function at($timestamp){
        $bits='';
        foreach(str_split($this->secret) as $c)$bits.=sprintf('%05b',strpos(BASE32_CHARS,$c));
        $key=implode('',array_map(fn($b)=>chr(bindec($b)),str_split($bits,8)));
        $mac=hash_hmac('sha1',pack('J',intdiv($timestamp,30)),$key,true);
        $offset=ord($mac[19])&15;
        return sprintf('%06d',(unpack('N',substr($mac,$offset,4))[1]&0x7fffffff)%1000000);
    }
    function provisioning_uri($email,$issuer_name){
        return 'otpauth://totp/'.rawurlencode($issuer_name).':'.rawurlencode($email).'?secret='.$this->secret.'&issuer='.rawurlencode($issuer_name);
    }
}
function pk_pyotp_TOTP($secret){return new Authenticator($secret);}
function pk_qr_response($uri){
    $opts=new chillerlan\QRCode\QROptions(['outputBase64'=>false,'outputType'=>'svg']);
    return pk_Response((new chillerlan\QRCode\QRCode($opts))->render($uri),media_type:'image/svg+xml');
}
