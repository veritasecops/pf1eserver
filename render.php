<?php
class SafeHtml implements Stringable{
    function __construct(private string $value){}
    function __toString():string{return $this->value;}
}
function pk_Markup($s){return new SafeHtml($s);}
function pk_html_escape($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pk_escape($v){return new SafeHtml(pk_html_escape($v));}
function viewString($v){return $v===null?'':pk_str($v);}
function escaped($v){return $v instanceof SafeHtml?(string)$v:pk_html_escape(viewString($v));}
function viewAttr($v,$key){
    if($v===null||$key===null)return null;
    if($v instanceof Bag||is_array($v)||is_string($v))return at($v,$key);
    return $v->$key??null;
}
function viewFilter($filter,$v,...$args){
    $a=$args[0]??null;
    switch($filter){
        case 'safe':return new SafeHtml(viewString($v));
        case 'tojson':return new SafeHtml(json_encode($v,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_THROW_ON_ERROR));
        case 'length':return pk_len($v??[]);
        case 'default':return $v??$a;
        case 'format':return sprintf($v,...$args);
        case 'string':return viewString($v);
        case 'trim':return trim(viewString($v));
        case 'upper':case 'lower':case 'capitalize':return method(viewString($v),$filter);
        case 'urlencode':return pk_quote(viewString($v));
        case 'list':return pk_list($v);
        case 'join':return implode($a??'',array_map('viewString',seq($v)));
        case 'initials':return mb_strtoupper(implode('',array_map(fn($word)=>mb_substr($word,0,1),array_slice(preg_split('/\s+/u',trim($v)),0,2))));
        case 'date':return $v?gmdate('M d, Y',(int)$v):'Never';
        case 'sort':return pk_sorted($v,fn($x)=>is_string($x)?mb_strtolower($x):$x);
        case 'reverse':return pk_reversed($v);
        case 'max':return pk_max($v);
        case 'min':return pk_min($v);
        case 'dictsort':return pk_sorted(method($v,'items'),fn($pair)=>mb_strtolower((string)$pair[0]));
        case 'batch':return pk_list(array_map('pk_list',array_chunk(seq($v),max(1,$a))));
        case 'select':return pk_filter(null,$v);
        case 'selectattr':return pk_filter(fn($x)=>containsVal($args[2],viewAttr($x,$a)),$v);
        case 'reject':return pk_filter(fn($x)=>!equalVal($x,$args[1]),$v);
        case 'groupby':
            $groups=[];foreach(seq($v) as $item)$groups[viewAttr($item,$a)][]=$item;
            ksort($groups);$r=pk_list();foreach($groups as $k=>$items)$r[]=pk_list([$k,pk_list($items)]);return $r;
    }
    throw new LogicException("Unknown view filter $filter");
}
function viewFile($template,$c,$blocks=[],$import=false){
    if(!preg_match('/^[a-z0-9_]+\.html$/D',$template))throw new LogicException('Unknown view');
    if($import)ob_start();
    require __DIR__.'/views/'.substr($template,0,-5).'.php';
    if($import){ob_end_clean();return $c;}
}
function pk_templates_TemplateResponse($request,$name,$context,$status_code=200){
    $level=ob_get_level();ob_start();
    try{
        viewFile($name,pairs($context)+['roles'=>setting('security_ROLES'),'monster_fields'=>'monster_links__monster_fields']);
        return pk_Response(mountedHtml(ob_get_clean()),$status_code,media_type:'text/html; charset=utf-8');
    }finally{while(ob_get_level()>$level)ob_end_clean();}
}
function help__articles(){
    $r=pk_list();
    foreach(setting('help_GUIDES') as [$slug,$title,$summary,$category]){
        $text=file_get_contents(__DIR__."/docs/$slug.md");
        $r[]=new Bag(compact('slug','title','summary','category','text'));
    }return $r;
}
