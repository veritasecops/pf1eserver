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
$psiInput = character_rules__defaults(1);
$psiInput['class_id'] = 'kineticist';
$psiInput['psionics'] = new Bag(['kineticist_element'=>' Fire ', 'psychic_discipline'=>'Dream']);
$psiInput = character_rules__clean($psiInput, 1, $catalog);
check(count($psiInput['psionics']) === 4 && !isset($psiInput['psionics']['psychic_discipline']), 'Wizard filters psionics by class');
$hero = recordOf('Character', id:15, name:'Borkarr', class_name:'Kineticist', level:1, ancestry:'Human', notes:'', is_npc:false,
    sheet_data:new Bag(['input'=>$psiInput, 'catalog'=>$catalog, 'computed'=>character_rules__calculate($psiInput,new Bag,$catalog)]), play_data:new Bag);
$owner = recordOf('User', id:1, name:'Player');
$context = deluxe_sheet__view_context($hero,$owner);
check($context['deluxe']['psi_kineticist_element'] === 'Fire', 'Wizard choices reach the character sheet');
$form = new Form;
foreach ($context['sheet_fields'] as $key) $form->push($key, $key === 'psi_kineticist_count' ? '2' : ($context['deluxe'][$key] ?? ''));
[$parsed,$errors] = deluxe_sheet__parse_sheet($form, catalog:$catalog, character:$hero);
check(!count($errors) && $parsed['psi_kineticist_count'] === '2', 'Sheet accepts burn');
$hero->play_data = pk_json_loads('{"class_levels":[["fighter",2],["psychic",1],["kineticist",6]],"psi_kineticist_count":"2"}');
$hero->level = 9;
$fields = deluxe_sheet__fields_for($catalog,$hero);
check(isset($fields['psi_kineticist_count'],$fields['psi_psychic_count']) && !isset($fields['psi_medium_count']), 'Multiclass psionics');
check(deluxe_sheet__sheet_values($hero,$owner)['psi_kineticist_count'] === '2', 'Saved burn survives reload');
$mixed = deluxe_sheet__view_context($hero,$owner);
$mixed['deluxe']['feature.40'] = 'Infusion: Example';
$blocks = feature_links__sheet_ability_blocks($mixed['deluxe'],$hero,$catalog);
$groups = psionics__ability_groups($blocks,$mixed['psionic_classes']);
check(count($groups['class']) && count($groups['psychic']) && count($groups['kineticist']), 'Separate multiclass ability tables');
check(array_sum(array_map('count',$groups)) === count($blocks['class']), 'Every ability appears once');
foreach ($groups as $group => $rows) {
    foreach ($rows as [$name]) {
        check($blocks['catalog_entries'][$name]['class_id'] === ($group === 'class' ? 'fighter' : $group), 'Ability matches its source class');
    }
}
ob_start();
viewFile('sheet_abilities.html', ['ability_blocks'=>$blocks, 'ability_group'=>'kineticist', 'ability_groups'=>$groups,
    'sheet_label'=>'deluxe_sheet__sheet_label', 'source_note'=>fn()=>'']);
$abilityHtml = ob_get_clean();
check(substr_count($abilityHtml,'data-class-ability-input="40"') === 1 && str_contains($abilityHtml,'>Example</textarea>'), 'Moved infusion retains its editable choice');
check(str_contains($abilityHtml,'data-remove-class-ability="kineticist:burn"') && str_contains($abilityHtml,'data-add-class-ability="kineticist"'), 'Kineticist ability controls');
$kinetic = psionics__kineticist_inputs($groups['kineticist'], $blocks);
check($kinetic['sources']['Infusion: Example'] === 'infusions' && isset($kinetic['extra']['infusions']), 'Infusion choice and prior wizard entries stay separate');
check(in_array('element', $kinetic['inputs'], true) && in_array('blast', $kinetic['inputs'], true), 'Unassigned focus and blast use wizard fields');
check(!in_array('infusions', $kinetic['inputs'], true), 'Infusion specialization does not supply infusions');
check(!psionics__fields(['fighter'=>1,'psychic'=>0]), 'No psionics without an eligible level');
foreach (['medium','psychic','mesmerist','occultist','spiritualist','kineticist'] as $id) {
    check(isset(psionics__fields([$id=>1])['psi_'.$id.'_count']), "Psionics for $id");
}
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
$domain='https://yonkovator.com';
check(notifications__normalize_base_url($domain)===$domain.'/pathkeeper','Mounted email origin');
check(notifications__normalize_base_url($domain.'/pathkeeper/')===$domain.'/pathkeeper','Explicit email URL');
$_SERVER['REQUEST_URI']='/help';
check(siteUrl('/login')==='/login'&&routePath()==='/help'&&mountedHtml($sample)===$sample,'Root installation');
check(notifications__normalize_base_url($domain.'/pathkeeper')===$domain.'/pathkeeper','CLI migration URL');
echo "Subdirectory, email and root URL checks passed.\n";
