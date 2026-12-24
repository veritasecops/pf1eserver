<?php
// Safe on a new host. Does not load any credentials or connect to a database.
function check($ok,$message){if(!$ok){fwrite(STDERR,"Check failed: $message\n");exit(1);}}
check(PHP_VERSION_ID>=80200,'PHP 8.2 or newer');
foreach(['pdo_mysql','mbstring','intl','gd','exif','openssl','sodium','curl','fileinfo'] as $ext)check(extension_loaded($ext),$ext);
check(in_array('argon2id',password_algos(),true),'Argon2id support');
foreach(['imagejpeg','imagepng','imagecreatefromwebp'] as $func)check(function_exists($func),$func);
require dirname(__DIR__).'/bootstrap.php';
set_error_handler(function($level,$msg,$file,$line){if(error_reporting()&$level)throw new ErrorException($msg,0,$level,$file,$line);});
$root=dirname(__DIR__);
$routes=json_decode(file_get_contents($root.'/app/routes.json'),true,flags:JSON_THROW_ON_ERROR);
foreach($routes as [$verb,$path,$handler])check(function_exists($handler),"$verb $path");
foreach(glob($root.'/views/*.php') as $file)token_get_all(file_get_contents($file),TOKEN_PARSE);
foreach(glob($root.'/data/*.json') as $file)json_decode(file_get_contents($file),false,512,JSON_THROW_ON_ERROR);
check(count(help__articles())===16,'Help documents');
check(str_contains(pk_qr_response('test')->body,'<svg'),'QR renderer');
check(pk_pyotp_TOTP('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ')->at(59)==='287082','Authenticator test vector');
foreach(['slow'=>3000,'medium'=>2000,'fast'=>1300] as $speed=>$threshold){
    check(advancement__level_for($threshold-1,$speed)===1&&advancement__level_for($threshold,$speed)===2,"XP thresholds for $speed");
}
$catalog=dataset('catalog');
foreach(setting('pf1_data_CLASSES') as $class){
    $input=character_rules__defaults(1);$input['class_id']=$class;
    $stats=character_rules__calculate($input,new Bag,$catalog);
    check($stats['hp']>0&&count($stats['scores'])===6,"Class calculations for $class");
}
$input=character_rules__defaults(1);
method($input,'update',pk_json_loads('{"name":"Seren Ashfall","class_id":"fighter","skills":{"climb":1,"perception":1,"ride":1},"feats":[{"name":"Improved Initiative"},{"name":"Toughness"}],"bonus_feat":{"name":"Combat Reflexes"},"equipment":{"longsword":1,"leather":1,"heavy-shield":1,"backpack":1,"outfit":1},"weapon":"longsword","armor":"leather","shield":"heavy-shield"}'));
$stats=character_rules__calculate(character_rules__clean($input,1,$catalog),new Bag,$catalog);
check(!count($stats['errors'])&&$stats['hp']===14&&$stats['ac']===14,'Fighter creation and equipment');
check((string)rulebook_search__excerpt('<b>magic</b>',pk_list(['magic']))==='&lt;b&gt;<mark>magic</mark>&lt;/b&gt;','Escaped rulebook search');
check(count(npc_codex__entries())>=388,'NPC catalog');
check(is_file($root.'/schema.sql')&&is_file($root.'/public/static/books/eng.traineddata.gz'),'Deployment files');
echo count($routes)." routes, PHP extensions, views, catalogs, rules, search and authenticator checks passed.\n";

// Simulate Apache's original request URI without needing a web server or database.
$_SERVER['REQUEST_METHOD']='GET';
$_SERVER['REQUEST_URI']='/pathkeeper/help/signup?q=one';
check(routePath()==='/help/signup','Subdirectory routing');
check(siteUrl('/characters/2?edit=1#skills')==='/pathkeeper/characters/2?edit=1#skills','Query and fragment');
check(siteUrl('/pathkeeper/help')==='/pathkeeper/help','No duplicate mount');
check(pk_RedirectResponse('/login')->headers['Location']==='/pathkeeper/login','Login redirect');
check(json_decode(pk_JSONResponse(['location'=>'/characters'])->body)->location==='/pathkeeper/characters','Wizard redirect');
check(json_decode(pk_JSONResponse(['url'=>'/static/images/a.jpg'])->body)->url==='/pathkeeper/static/images/a.jpg','Image URL');
$sample='<a href="/help">/help</a><input value="/login"><a href="https://www.aonprd.com/">Rules</a>';
check(mountedHtml($sample)===str_replace('href="/help"','href="/pathkeeper/help"',$sample),'Preserve user content and external links');
check(str_contains(handleRequest(new Request)->body,'href="/pathkeeper/static/mark.svg"'),'Subdirectory assets');
$domain='https://www.yonkovator.com';
check(notifications__normalize_base_url($domain)===$domain.'/pathkeeper','Mounted email origin');
check(notifications__normalize_base_url($domain.'/pathkeeper/')===$domain.'/pathkeeper','Explicit email URL');
$_SERVER['REQUEST_URI']='/help';
check(siteUrl('/login')==='/login'&&routePath()==='/help'&&mountedHtml($sample)===$sample,'Root installation');
check(notifications__normalize_base_url($domain.'/pathkeeper')===$domain.'/pathkeeper','CLI migration URL');
echo "Subdirectory, email and root URL checks passed.\n";
