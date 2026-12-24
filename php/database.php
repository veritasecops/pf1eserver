<?php
// All identifiers originate in the schema. Request values travel as PDO parameters.
function connectDb(){
    $cfg=pk_settings();
    $p=new PDO($cfg->dsn,$cfg->user,$cfg->password,[PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $p->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
    return $p;
}
class Model{
    public $table,$pk,$cols,$version;
    function __construct(public string $_name){
        static $schema;
        $schema??=json_decode(file_get_contents(__DIR__.'/app/schema.json'),true);
        foreach($schema[$_name] as $k=>$v)$this->$k=$v;
    }
    function __get($key){
        if(!isset($this->cols[$key]))throw new LogicException("$this->_name.$key");
        return new Sql("`$this->table`.`$key`",[],$this,$this->cols[$key][0]);
    }
    function encode($k,$v){return encodeValue($this->cols[$k][0],$v);}
}
function model($name){static $m=[];return $m[$name]??=new Model($name);}
function encodeValue($type,$v){
    if($v===null)return null;
    return match($type){'DATETIME'=>gmdate('Y-m-d H:i:s',(int)$v).sprintf('.%06d',(int)(($v-floor($v))*1000000)),'JSON'=>pk_json_dumps($v),'BOOLEAN'=>(int)$v,default=>$v};
}
function decodeValue($type,$v){
    if($v===null)return null;
    return match($type){'DATETIME'=>(float)(new DateTimeImmutable($v))->format('U.u'),'JSON'=>pk_json_loads($v),'BOOLEAN'=>(bool)$v,'BIGINT','INTEGER'=>(int)$v,default=>$v};
}
#[AllowDynamicProperties]
class Row {
    function __construct(public Model $_model,$data){
        foreach($_model->cols as $k=>[$type,$default])$this->$k=array_key_exists($k,$data)?$data[$k]:($default==='now'?pk_utcnow():$default);
    }
    function snapshot(){
        $r=[];foreach($this->_model->cols as $k=>$col)$r[$k]=$this->_model->encode($k,$this->$k);
        return $r;
    }
}
function recordOf($type,...$data){return new Row(model($type),$data);}
class Sql{
    function __construct(public $text,public $args=[],public $source=null,public $type=null){}
    function operation($op,$right){
        $symbol=match($op){'Eq'=>'=','NotEq'=>'<>','Gt'=>'>','Lt'=>'<','GtE'=>'>=','LtE'=>'<=','BitAnd'=>'AND','BitOr'=>'OR','Like'=>'LIKE','Mask'=>'&'};
        if(!$right instanceof self)$right=new self('?',[encodeValue($this->type,$right)]);
        return new self("($this->text $symbol $right->text)",[...$this->args,...$right->args],$this->source,$op==='Mask'?'INTEGER':'BOOLEAN');
    }
    function is_($v){return new self($this->text.' IS '.($v===null?'NULL':($v?'TRUE':'FALSE')),[],null,'BOOLEAN');}
    function is_not($v){return new self($this->text.' IS NOT NULL',[],null,'BOOLEAN');}
    function in_($v){$a=seq($v);return new self($a?$this->text.' IN ('.implode(',',array_fill(0,count($a),'?')).')':'FALSE',$a);}
    function ilike($v){return $this->operation('Like',$v);}
    function contains($v,$autoescape=true){return $this->ilike('%'.addcslashes($v,'\\%_').'%');}
    function desc(){return new self($this->text.' DESC',$this->args);}
    function label($name){return $this;}
    function bitwise_and($v){return $this->operation('Mask',$v);}
    function in_boolean_mode(){return new self(substr($this->text,0,-1).' IN BOOLEAN MODE)',$this->args);}
}
function pk_func_count(){return new Sql('COUNT(*)',[],null,'INTEGER');}
function pk_match($col,$against){return new Sql("MATCH ($col->text) AGAINST (?)",[$against]);}
function pk_and_($a,$b){return $a->operation('BitAnd',$b);}
function pk_or_($a,$b){return $a->operation('BitOr',$b);}
function pk_select(...$cols){return new Query($cols);}
function pk_delete($m){return new Query([$m],'DELETE');}
function pk_update($m){return new Query([$m],'UPDATE');}
class Query{
    public $from,$joins=[],$conditions=[],$order=[],$group=[],$changes=[],$limit=null,$offset=0,$lock=false,$reload=false,$db;
    function __construct(public array $cols,public string $action='SELECT'){
        $this->from=$cols[0] instanceof Model?$cols[0]:$cols[0]->source;
    }
    function select_from($m){$this->from=$m;return $this;}
    function subquery(){return clone $this;}
    function join($m,$on=null,$outer=false){
        $on??=op('Eq',$m->book_id,model('Rulebook')->id);
        $this->joins[]=[$outer?'LEFT JOIN':'JOIN',$m,$on];return $this;
    }
    function outerjoin($m,$on=null){return $this->join($m,$on,true);}
    function where(...$conds){$q=clone $this;array_push($q->conditions,...$conds);return $q;}
    function filter(...$a){return $this->where(...$a);}
    function delete(){return $this->db->execute($this);}
    function values(...$a){$this->changes=$a;return $this;}
    function add_columns(...$a){array_push($this->cols,...$a);return $this;}
    function order_by(...$a){$this->order=$a;return $this;}
    function group_by(...$a){$this->group=$a;return $this;}
    function limit($n){$q=clone $this;$q->limit=(int)$n;return $q;}
    function offset($n){$this->offset=(int)$n;return $this;}
    function with_for_update(...$opts){$this->lock=true;return $this;}
    function execution_options($populate_existing=true){$this->reload=$populate_existing;return $this;}
    function compile($sub=false){
        $args=[];$table=$this->from->table??'';
        if($this->action==='SELECT'){
            $names=[];
            foreach($this->cols as $col){
                if($col instanceof Model)foreach($col->cols as $key=>$spec)$names[]="`$col->table`.`$key`";
                else {$names[]=$col->text;array_push($args,...$col->args);}
            }
            if($sub)foreach($names as $i=>$v)$names[$i]=$v." AS c$i";
            $s='SELECT '.implode(',',$names).' FROM ';
            if($this->from instanceof self){[$nested,$values]=$this->from->compile(true);$s.="($nested) q";array_push($args,...$values);}
            else $s.="`$table`";
        }elseif($this->action==='DELETE')$s="DELETE FROM `$table`";
        else {
            $sets=[];foreach($this->changes as $k=>$v){$sets[]="`$k`=?";$args[]=$this->from->encode($k,$v);}
            $s="UPDATE `$table` SET ".implode(',',$sets);
        }
        foreach($this->joins as [$join,$m,$on]){$s.=" $join `$m->table` ON $on->text";array_push($args,...$on->args);}
        foreach([' WHERE '=>[$this->conditions,' AND '],' GROUP BY '=>[$this->group,','],' ORDER BY '=>[$this->order,',']] as $keyword=>[$terms,$sep]){
            if(!$terms)continue;
            $pieces=[];foreach($terms as $expr){$pieces[]=$expr->text;array_push($args,...$expr->args);}
            $s.=$keyword.implode($sep,$pieces);
        }
        if($this->limit!==null)$s.=" LIMIT $this->limit OFFSET $this->offset";
        if($this->lock)$s.=' FOR UPDATE';
        return [$s,$args];
    }
}
class Database{
    public PDO $pdo;
    public Bag $info;
    private $loaded=[],$original=[],$pending=[];
    function __construct(){
        $this->pdo=connectDb();$this->info=new Bag;
    }
    function run($sql,$values=[]){
        if(!$this->pdo->inTransaction())$this->pdo->beginTransaction();
        try{$st=$this->pdo->prepare($sql);$st->execute($values);return $st;}
        catch(PDOException $ex){
            if(in_array($ex->getCode(),['23000','40001'])){$this->rollback();throw new HttpFailure(409,'A conflicting record already exists or was changed. Reload before trying again.');}
            throw $ex;
        }
    }
    function identity($m,$values){return $m->_name.json_encode(array_map(fn($k)=>(string)$values[$k],$m->pk));}
    function track($row){
        $snap=$row->snapshot();$id=$this->identity($row->_model,$snap);
        $this->loaded[$id]=$row;$this->original[$id]=$snap;
    }
    function add($row){
        if(!in_array($row,$this->loaded,true))$this->pending[spl_object_id($row)]=$row;
    }
    function add_all($rows){foreach($rows as $r)$this->add($r);}
    function flush(){
        foreach($this->pending as $i=>$row){
            $m=$row->_model;$a=$row->snapshot();
            $this->run("INSERT INTO `$m->table` (`".implode('`,`',array_keys($a))."`) VALUES (".implode(',',array_fill(0,count($a),'?')).')',array_values($a));
            if(array_key_exists('id',$a)&&$a['id']===null)$row->id=(int)$this->pdo->lastInsertId();
            unset($this->pending[$i]);$this->track($row);
        }
        foreach($this->loaded as $id=>$row){
            $m=$row->_model;$before=$this->original[$id];$after=$row->snapshot();$dirty=[];
            foreach($after as $k=>$v)if($before[$k]!==$v)$dirty[$k]=$v;
            if(!$dirty)continue;
            if($m->version)$dirty['version']=$row->version=$before['version']+1;
            [$where,$args]=$this->condition($m,$before);
            $set=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($dirty)));
            $st=$this->run("UPDATE `$m->table` SET $set WHERE $where",[...array_values($dirty),...$args]);
            if($m->version&&!$st->rowCount())$this->conflict();
            $this->track($row);
        }
    }
    function conflict(){$this->rollback();throw new HttpFailure(409,'This record changed in another window. Reload before editing again.');}
    function condition($m,$v){
        $keys=$m->pk;if($m->version)$keys[]='version';
        return [implode(' AND ',array_map(fn($k)=>"`$k`=?",$keys)),array_map(fn($k)=>$v[$k],$keys)];
    }
    function delete($r){
        $m=$r->_model;$id=$this->identity($m,(array)$r);
        [$where,$values]=$this->condition($m,$this->original[$id]);
        $st=$this->run("DELETE FROM `$m->table` WHERE $where",$values);
        if($m->version&&!$st->rowCount())$this->conflict();
        unset($this->loaded[$id],$this->original[$id]);
    }
    function query($m){$q=pk_delete($m);$q->db=$this;return $q;}
    function execute($q){
        if($this->pending||$q->reload||$q->action!=='SELECT')$this->flush();
        $st=$this->run(...$q->compile());$out=pk_list();
        if($q->action!=='SELECT'){
            if($q->changes)foreach($this->loaded as $r)if($r->_model===$q->from)$this->refresh($r);
            return $out;
        }
        while($raw=$st->fetch(PDO::FETCH_NUM)){
            $i=0;$items=pk_list();
            foreach($q->cols as $c){
                if($c instanceof Sql){$items[]=decodeValue($c->type,$raw[$i++]);continue;}
                $a=[];foreach($c->cols as $k=>[$type])$a[$k]=decodeValue($type,$raw[$i++]);
                $id=$this->identity($c,$a);$row=$this->loaded[$id]??null;
                if(!$row||$q->reload){
                    if($row)foreach($a as $k=>$v)$row->$k=$v;
                    else $row=new Row($c,$a);
                    $this->track($row);
                }
                $items[]=$row;
            }
            $out[]=$items;
        }
        return $out;
    }
    function scalars($q){$r=pk_list();foreach($this->execute($q) as $v)$r[]=$v[0];return $r;}
    function scalar($q){return $this->scalars($q)[0];}
    function get($m,$id,$with_for_update=false,$populate_existing=false){
        if($id===null)return null;
        $keys=array_combine($m->pk,$id instanceof Bag?seq($id):[$id]);$idx=$this->identity($m,$keys);
        if(!$with_for_update&&!$populate_existing&&isset($this->loaded[$idx]))return $this->loaded[$idx];
        $q=pk_select($m);foreach($keys as $k=>$v)$q=$q->where(op('Eq',$m->$k,$v));
        $q->lock=$with_for_update;$q->reload=$with_for_update||$populate_existing;
        return $this->scalar($q);
    }
    function refresh($r,$with_for_update=false){
        $m=$r->_model;
        if(!$this->get($m,pk_list(array_map(fn($k)=>$r->$k,$m->pk)),$with_for_update,true))$this->conflict();
    }
    function commit(){$this->flush();if($this->pdo->inTransaction())$this->pdo->commit();}
    function rollback(){if($this->pdo->inTransaction())$this->pdo->rollBack();$this->loaded=$this->original=$this->pending=[];}
}
function pk_commit($db){$db->commit();}
