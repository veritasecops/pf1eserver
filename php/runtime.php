<?php
// Ordered maps, sequences and sets used throughout the rules and view layers.
const UNSET_ARG = "\0unset\0";
function mapkey($x){return $x instanceof Bag ? "\0".json_encode($x) : ($x??"\0null");}
class Bag implements ArrayAccess,IteratorAggregate,Countable,JsonSerializable {
    public array $a=[];
    function __construct(array $values=[],public string $kind='map'){
        if($kind==='set'){foreach($values as $x)$this[]=$x;}else $this->a=$values;
    }
    function offsetExists(mixed $k):bool{return array_key_exists(mapkey($k),$this->a);}
    function offsetGet(mixed $k):mixed{
        if(is_int($k)&&$k<0&&$this->kind==='list')$k+=count($this);
        return $this->a[mapkey($k)]??($this->kind==='counter'?0:null);
    }
    function offsetSet(mixed $k,mixed $v):void{
        if($this->kind==='set')$this->a[mapkey($v)]=$v;
        elseif($k===null)$this->a[]=$v;
        else $this->a[mapkey($k)]=$v;
    }
    function offsetUnset(mixed $k):void{unset($this->a[mapkey($k)]);}
    function count():int{return count($this->a);}
    function keys(){return array_map(fn($k)=>is_string($k)&&str_starts_with($k,"\0")?pk_json_loads(substr($k,1)):$k,array_keys($this->a));}
    function getIterator():Traversable{yield from seq($this);}
    function jsonSerialize():mixed{return in_array($this->kind,['list','set'])?array_values($this->a):(object)$this->a;}
}
function mapping($entries){
    $r=new Bag;
    foreach($entries as $p)if(is_array($p))$r[$p[0]]=$p[1];else $r->a=array_replace($r->a,pairs($p));
    return $r;
}
function pairs($v){return $v instanceof Bag?$v->a:(array)$v;}
function seq($x){
    if($x instanceof Bag)return match($x->kind){'list'=>$x->a,'set'=>array_values($x->a),default=>$x->keys()};
    if(is_string($x))return mb_str_split($x);
    if($x instanceof Traversable)return iterator_to_array($x,false);
    return $x??[];
}
function wrap($x,$trusted=false){
    if(is_object($x)){
        $a=(array)$x;
        if($trusted){
            if(isset($a['@pattern']))return pk_re_compile($a['@pattern'],$a['flags']);
            if(isset($a['@set']))return pk_set(wrap($a['@set'],true));
            if(isset($a['@pairs']))return pk_dict(wrap($a['@pairs'],true));
        }
        foreach($a as $k=>$v)$a[$k]=wrap($v,$trusted);
        return new Bag($a);
    }
    if(is_array($x)){foreach($x as $k=>$v)$x[$k]=wrap($v,$trusted);return new Bag($x,'list');}
    return $x;
}
function dataset($key){
    static $cache=[];
    return $cache[$key]??=wrap(json_decode(file_get_contents(__DIR__."/data/$key.json"),false,512,JSON_THROW_ON_ERROR),true);
}
function setting($key){
    static $cache,$values;
    $values??=json_decode(file_get_contents(__DIR__.'/app/constants.json'),false,512,JSON_THROW_ON_ERROR);
    return $cache[$key]??=wrap($values->$key,true);
}
function pk_json_loads($s){return wrap(json_decode($s,false,128,JSON_THROW_ON_ERROR));}
function pk_json_dumps($v,...$options){return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}
function copyOf($v){if(!($v instanceof Bag))return $v;$r=clone $v;foreach($v->a as $k=>$item)if(is_object($item))$r->a[$k]=copyOf($item);return $r;}
function pk_deepcopy($v){return copyOf($v);}
function attr($x,$k){return $x instanceof Bag?$x[$k]:($x?->$k);}
function pk_getattr($x,$k,$default=null){return attr($x,$k)??$default;}
function pk_setattr($x,$k,$v){$x->$k=$v;}
function pk_hasattr($x,$k){return property_exists($x,$k);}
function at($x,$k){
    if(is_string($x))return mb_substr($x,$k,1);
    return $x[$k]??($x instanceof Bag?$x[$k]:null);
}
function sliceOf($x,$start=null,$end=null,$step=null){
    $n=pk_len($x);$start=$start<0?max(0,$n+$start):($start??0);$end=$end<0?$n+$end:($end??$n);
    $len=max(0,$end-$start);
    if(is_string($x))return mb_substr($x,$start,$len);
    $a=array_slice(seq($x),$start,$len);
    if($step<0)$a=array_reverse($a);
    if(abs($step??1)>1)$a=array_values(array_filter($a,fn($i)=>$i%$step===0,ARRAY_FILTER_USE_KEY));
    return pk_list($a);
}
function truth($x){return is_string($x)?$x!=='':($x instanceof Countable?count($x)>0:(bool)$x);}
function pk_bool($x){return truth($x);}
function pk_len($x){return is_string($x)?mb_strlen($x):count($x);}
function pk_type($x){return match(true){is_int($x)=>'int',is_float($x)=>'float',is_string($x)=>'str',is_bool($x)=>'bool',$x instanceof Bag=>$x->kind=='map'?'dict':$x->kind,$x instanceof Row=>$x->_model,$x instanceof UploadFile=>'UploadFile',default=>null};}
function pk_isinstance($x,$types){
    if($types instanceof Bag){foreach($types as $t)if(pk_isinstance($x,$t))return true;return false;}
    if($types==='Decimal')return is_numeric($x);
    return pk_type($x)===$types;
}
function pk_str($x){return match(true){$x===true=>'True',$x===false=>'False',$x===null=>'None',$x instanceof Throwable=>$x->getMessage(),$x instanceof Bag=>pk_json_dumps($x),default=>(string)$x};}
function pk_int($x){
    if(is_bool($x)||is_int($x))return (int)$x;
    if(is_float($x))return (int)($x>=0?floor($x+1e-9):ceil($x-1e-9));
    if(!is_string($x)||!preg_match('/^[+-]?\d+$/D',trim($x)))throw new ValueError();
    return (int)$x;
}
function pk_float($x){if(!is_numeric($x)||!is_finite((float)$x))throw new ValueError();return (float)$x;}
function pk_Decimal($x){return pk_float($x);}
function pk_Fraction($v){$p=explode('/',(string)$v);return (float)$p[0]/($p[1]??1);}
function pk_floor($x){return (int)floor($x);}
function pk_abs($x){return abs($x);}
function pk_ord($x){return mb_ord($x);}
function pk_divmod($x,$y){return [(int)floor($x/$y),$x%$y];}
function fmt($x,$spec=null){
    if(!$spec)return pk_str($x);
    return match($spec){','=>number_format($x),'+','+f'=>($x>=0?'+':'').$x,'f'=>(string)$x,default=>sprintf('%'.$spec,$x)};
}
function pk_format($x,$s){return fmt($x,$s);}
function pk_range($a,$b=null,$step=1){
    if($b===null){$b=$a;$a=0;}
    return pk_list(($b-$a)*$step<=0?[]:range($a,$b-($step>0?1:-1),$step));
}
function pk_list($x=[]){return new Bag(array_values(seq($x)),'list');}
function pk_set($x=[]){return new Bag(seq($x),'set');}
function pk_dict(...$args){
    $r=new Bag;
    if(array_key_exists(0,$args)){
        $v=$args[0];unset($args[0]);
        if($v instanceof Bag&&$v->kind!=='list')$r->a=$v->a;
        else foreach(seq($v) as [$k,$x])$r[$k]=$x;
    }
    $r->a=array_replace($r->a,$args);return $r;
}
function pk_dict_fromkeys($x,$v=null){$r=new Bag;foreach(seq($x) as $k)$r[$k]=$v;return $r;}
function pk_Counter($x=[]){$r=new Bag([],'counter');foreach(seq($x) as $v)$r[$v]=$r[$v]+1;return $r;}
function pk_iter($x){return pk_list($x);}
function pk_next($x,$default=null){if($x instanceof Bag&&$x->kind==='list')return count($x)?array_shift($x->a):$default;foreach(seq($x) as $v)return $v;return $default;}
function pk_enumerate($x,$start=0){$r=[];foreach(seq($x) as $v)$r[]=pk_list([$start++,$v]);return pk_list($r);}
function pk_zip(...$args){$a=array_map('seq',$args);$r=[];for($i=0,$n=min(array_map('count',$a));$i<$n;$i++)$r[]=pk_list(array_column($a,$i));return pk_list($r);}
function pk_sum($x,$start=0){foreach(seq($x) as $v)$start+=$v;return $start;}
function pk_any($x){foreach(seq($x) as $v)if(truth($v))return true;return false;}
function pk_all($x){foreach(seq($x) as $v)if(!truth($v))return false;return true;}
function pk_filter($f,$x){return pk_list(array_filter(seq($x),$f??'truth'));}
function pk_map($f,$x){return pk_list(array_map(match($f){'int'=>'pk_int','str'=>'pk_str','tuple'=>'pk_list',default=>$f},seq($x)));}
function pk_bisect_right($x,$v){$i=0;foreach(seq($x) as $a){if($a>$v)break;$i++;}return $i;}
function pk_reversed($v){return pk_list(array_reverse(seq($v)));}
function cmpVal($a,$b){
    if(is_string($a)&&is_string($b))return strcmp($a,$b);
    if($a instanceof Bag&&$b instanceof Bag){$x=seq($a);$y=seq($b);foreach($x as $i=>$v){if(!array_key_exists($i,$y))return 1;if($c=cmpVal($v,$y[$i]))return $c;}return count($x)<=>count($y);}
    return $a<=>$b;
}
function pk_sorted($x,$key=null,$reverse=false){
    $a=seq($x);$keys=$key?array_map($key,$a):$a;
    $indices=array_keys($a);
    usort($indices,fn($i,$j)=>cmpVal($keys[$i],$keys[$j])*($reverse?-1:1));
    return pk_list(array_map(fn($i)=>$a[$i],$indices));
}
function extreme($sign,$args){
    $key=$args['key']??null;$res=$args['default']??null;unset($args['key'],$args['default']);
    $first=true;
    foreach(count($args)==1?seq($args[0]):$args as $v){
        $k=$key?$key($v):$v;
        if($first||$sign*cmpVal($k,$best)>0){$best=$k;$res=$v;$first=false;}
    }return $res;
}
function pk_max(...$args){return extreme(1,$args);}
function pk_min(...$args){return extreme(-1,$args);}
function equalVal($a,$b){
    if($a===$b)return true;
    if($a instanceof Bag&&$b instanceof Bag){
        if($a->kind!==$b->kind||count($a)!==count($b))return false;
        foreach($a->a as $k=>$v)if(!array_key_exists($k,$b->a)||!equalVal($v,$b->a[$k]))return false;
        return true;
    }
    return (is_int($a)||is_float($a))&&(is_float($b)||is_int($b))&&$a==$b;
}
function containsVal($b,$a){
    if(is_string($b))return str_contains($b,$a);
    if($b instanceof Bag&&$b->kind!=='list')return isset($b[$a]);
    foreach(seq($b) as $x)if(equalVal($a,$x))return true;
    return false;
}
function op($o,$a,$b){
    if($a instanceof Sql)return $a->operation($o,$b);
    if($o==='In'||$o==='NotIn')return containsVal($b,$a)===($o==='In');
    if($o==='Eq'||$o==='NotEq')return equalVal($a,$b)===($o==='Eq');
    if($a instanceof Bag){
        if($o==='Add')return pk_list(array_merge(seq($a),seq($b)));
        if($o==='Mult')return pk_list(array_merge(...array_fill(0,max(0,$b),seq($a))));
        if($o==='BitOr')return $a->kind==='map'?mapping([$a,$b]):pk_set(array_merge(seq($a),seq($b)));
        if($o==='Sub'||$o==='BitAnd')return pk_set(array_filter(seq($a),fn($x)=>containsVal($b,$x)===($o==='BitAnd')));
        if($a->kind==='set'&&($o==='LtE'||$o==='GtE'))return !truth($o==='LtE'?op('Sub',$a,$b):op('Sub',$b,$a));
    }
    return match($o){
        'Add'=>is_string($a)?$a.$b:($a instanceof SafeHtml?new SafeHtml($a.$b):$a+$b),
        'Sub'=>$a-$b,'Mult'=>is_string($a)?str_repeat($a,max(0,$b)):$a*$b,'Div'=>$a/$b,'FloorDiv'=>(int)floor($a/$b),
        'Mod'=>$a%$b,'Pow'=>$a**$b,'BitOr'=>$a|$b,'BitAnd'=>$a&$b,
        'Lt'=>cmpVal($a,$b)<0,'LtE'=>cmpVal($a,$b)<=0,'Gt'=>cmpVal($a,$b)>0,'GtE'=>cmpVal($a,$b)>=0
    };
}
function method($x,$m,...$args){
    $a=$args[0]??null;$b=$args[1]??null;
    if($x instanceof Bag){
        switch($m){
        case 'get':return $x->offsetExists($a)?$x[$a]:$b;
        case 'getlist':return pk_list($x->multi[$a]??(isset($x[$a])?[$x[$a]]:[]));
        case 'multi_items':if($x instanceof Form)return pk_list($x->entries);
        case 'items':$r=[];foreach($x->keys() as $k)$r[]=pk_list([$k,$x[$k]]);return pk_list($r);
        case 'keys':return pk_set($x->keys());
        case 'values':return pk_list($x->a);
        case 'copy':return clone $x;
        case 'all':return $x;
        case 'first':return $x[0];
        case 'clear':$x->a=[];return;
        case 'setdefault':if(!isset($x[$a]))$x[$a]=$b;return $x[$a];
        case 'add':case 'append':$x[]=$a;return;
        case 'insert':array_splice($x->a,$a,0,[$b]);return;
        case 'difference':return op('Sub',$x,$a);
        case 'discard':unset($x[$a]);return;
        case 'pop':if($a===null)return array_pop($x->a);$v=$x[$a]??$b;unset($x[$a]);return $v;
        case 'extend':case 'update':
            if($x->kind==='map')$x->a=array_replace($x->a,pk_dict(...$args)->a);
            else foreach(seq($a) as $v)$x[]=$v;
            return;
        case 'index':case 'remove':
            foreach($x->a as $i=>$v)if(equalVal($v,$a)){
                if($m==='index')return $i;
                if($x->kind==='list')array_splice($x->a,$i,1);else unset($x->a[$i]);return;
            }
            throw new ValueError('Missing value');
        case 'sort':$x->a=pk_sorted($x,...$args)->a;return;
        case 'count':return count(array_filter(seq($x),fn($v)=>equalVal($v,$a)));
        case 'close':return;
        }
    }
    if(is_object($x)&&!($x instanceof SafeHtml))return $x->$m(...$args);
    $safe=$x instanceof SafeHtml;
    $s=(string)$x;
    switch($m){
    case 'strip':case 'rstrip':return $m==='strip'?trim($s,$a??" \t\n\r\v\f"):rtrim($s,$a??" \t\n\r\v\f");
    case 'upper':return mb_strtoupper($s);
    case 'casefold':case 'lower':return mb_strtolower($s);
    case 'title':return mb_convert_case($s,MB_CASE_TITLE);
    case 'capitalize':return mb_strtoupper(mb_substr($s,0,1)).mb_strtolower(mb_substr($s,1));
    case 'islower':return mb_strtolower($s)===$s&&mb_strtoupper($s)!==$s;
    case 'isspace':return !!preg_match('/^\s+$/u',$s);
    case 'splitlines':return pk_list($s===''?[]:preg_split('/\R/u',preg_replace('/\R\z/u','',$s)));
    case 'rsplit':$pos=mb_strrpos($s,$a);return pk_list($pos===false?[$s]:[mb_substr($s,0,$pos),mb_substr($s,$pos+mb_strlen($a))]);
    case 'split':$lim=$b===null?PHP_INT_MAX:$b+1;return pk_list($a===null?preg_split('/\s+/u',trim($s),$lim,PREG_SPLIT_NO_EMPTY):explode($a,$s,$lim));
    case 'partition':$parts=explode($a,$s,2);return pk_list([$parts[0],isset($parts[1])?$a:'',$parts[1]??'']);
    case 'startswith':case 'endswith':foreach(is_string($a)?[$a]:seq($a) as $p)if($m==='startswith'?str_starts_with($s,$p):str_ends_with($s,$p))return true;return false;
    case 'replace':return str_replace($a,$b,$s);
    case 'removeprefix':return str_starts_with($s,$a)?substr($s,strlen($a)):$s;
    case 'removesuffix':return $a!==''&&str_ends_with($s,$a)?substr($s,0,-strlen($a)):$s;
    case 'join':$r=implode($s,seq($a));return $safe?new SafeHtml($r):$r;
    case 'format':if($s==='{:,}')return number_format($a);foreach($args as $k=>$v)$s=str_replace(is_int($k)?'{}':'{'.$k.'}',(string)$v,$s);return $safe?new SafeHtml($s):$s;
    case 'encode':if($a==='idna'&&!str_contains($s,':'))return idn_to_ascii($s)?:throw new ValueError();return $s;
    case 'decode':case 'hexdigest':return $s;
    case 'is_finite':return is_finite($x);
    case 'to_integral_value':return round($x);
    case 'copy_abs':return abs($x);
    case 'as_tuple':return (object)['exponent'=>-strlen(explode('.',$s)[1]??'')];
    case 'isoformat':return gmdate('Y-m-d\TH:i:s',(int)$x);
    case 'strftime':return gmdate(strtr($a,['%b'=>'M','%d'=>'d','%Y'=>'Y','%H'=>'H','%M'=>'i','%S'=>'s']),(int)$x);
    case 'count':return substr_count($s,$a);
    }
    throw new LogicException("Unsupported method $m");
}

class MatchResult extends Bag{
    function __construct($match,private int $pos){parent::__construct($match,'list');}
    function start(){return $this->pos;}
    function end(){return $this->pos+mb_strlen($this[0]);}
    function groups(){return sliceOf($this,1);}
}
class Pattern{
    function __construct(public $pattern,public $flags=0){}
    function expr($mode=''){
        $p=str_replace('~','\~',$this->pattern);
        if($mode==='full')$p='\A(?:'.$p.')\z';
        if($mode==='match')$p='\A(?:'.$p.')';
        return '~'.$p.'~u'.($this->flags&2?'i':'').($this->flags&8?'m':'').($this->flags&16?'s':'').($this->flags&64?'x':'');
    }
    function result($m,$s){return new MatchResult(array_column($m,0),mb_strlen(substr($s,0,$m[0][1])));}
    function search($s,$mode=''){return preg_match($this->expr($mode),$s,$m,PREG_UNMATCHED_AS_NULL|PREG_OFFSET_CAPTURE)?$this->result($m,$s):null;}
    function fullmatch($s){return $this->search($s,'full');}
    function match($s){return $this->search($s,'match');}
    function finditer($s){
        preg_match_all($this->expr(),$s,$ms,PREG_SET_ORDER|PREG_UNMATCHED_AS_NULL|PREG_OFFSET_CAPTURE);
        return pk_list(array_map(fn($m)=>$this->result($m,$s),$ms));
    }
    function findall($s){
        preg_match_all($this->expr(),$s,$ms,PREG_SET_ORDER);
        return pk_list(array_map(fn($m)=>count($m)>2?pk_list(array_slice($m,1)):($m[1]??$m[0]),$ms));
    }
    function split($s,$maxsplit=0){return pk_list(preg_split($this->expr(),$s,$maxsplit?$maxsplit+1:-1,PREG_SPLIT_DELIM_CAPTURE));}
    function sub($r,$s,$count=0){return $r instanceof Closure?preg_replace_callback($this->expr(),fn($m)=>$r(pk_list($m)),$s,$count?:-1):preg_replace($this->expr(),$r,$s,$count?:-1);}
}
function pk_re_compile($pattern,$flags=0){return new Pattern($pattern,$flags);}
function pk_re_escape($s){return preg_quote($s);}
function pk_re_match($p,$s,$flags=0){return (new Pattern($p,$flags))->match($s);}
function pk_re_fullmatch($p,$s,$flags=0){return (new Pattern($p,$flags))->fullmatch($s);}
function pk_re_search($p,$s,$flags=0){return (new Pattern($p,$flags))->search($s);}
function pk_re_finditer($p,$s,$flags=0){return (new Pattern($p,$flags))->finditer($s);}
function pk_re_findall($p,$s,$flags=0){return (new Pattern($p,$flags))->findall($s);}
function pk_re_split($p,$s,$maxsplit=0,$flags=0){return (new Pattern($p,$flags))->split($s,$maxsplit);}
function pk_re_sub($p,$r,$s,$count=0,$flags=0){return (new Pattern($p,$flags))->sub($r,$s,$count);}
function pk_re_subn($p,$r,$s){return [preg_replace((new Pattern($p))->expr(),$r,$s,-1,$n),$n];}
function pk_urlsplit($s){
    $p=parse_url($s);
    if($p===false)throw new ValueError();
    return (object)['scheme'=>strtolower($p['scheme']??''),'hostname'=>strtolower(trim($p['host']??'','[]')),'username'=>$p['user']??null,'password'=>$p['pass']??null,'port'=>$p['port']??null,'path'=>$p['path']??'','query'=>$p['query']??'','fragment'=>$p['fragment']??'','netloc'=>$p['host']??''];
}
function pk_urlunsplit($p){return $p[0].'://'.$p[1].$p[2];}
function pk_quote($v,$safe='/'){return strtr(rawurlencode($v),array_combine(array_map('rawurlencode',str_split($safe)),str_split($safe)));}
function pk_unquote($v){return rawurldecode($v);}
function pk_unquote_plus($v){return urldecode($v);}
function pk_urlencode($x){$r=[];foreach($x->kind==='map'?method($x,'items'):$x as [$k,$v])$r[]=urlencode($k).'='.urlencode($v);return implode('&',$r);}
function pk_parse_qs($s){$f=parseForm($s);$r=new Bag;foreach($f->multi as $k=>$v)$r[$k]=pk_list($v);return $r;}
function pk_SimpleNamespace(...$a){return (object)$a;}
function pk_ValueError($s=''){return new ValueError($s);}
function pk_uuid4(){return (object)['hex'=>bin2hex(random_bytes(16))];}
function pk_utcnow(){return microtime(true);}
function pk_time_time(){return time();}
function pk_timedelta($days=0,$seconds=0,$minutes=0,$hours=0){return $days*86400+$seconds+$minutes*60+$hours*3600;}
