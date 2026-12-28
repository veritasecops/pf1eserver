<?php
class Form extends Bag{
    public $multi=[],$entries=[];
    function push($key,$v){$this->multi[$key][]=$v;$this->entries[]=pk_list([$key,$v]);$this[$key]=$v;}
}
function parseForm($s){
    $f=new Form;
    foreach(explode('&',$s) as $pair){
        if($pair==='')continue;
        [$k,$v]=array_pad(explode('=',$pair,2),2,'');
        $f->push(preg_replace('/\[\]$/','',urldecode($k)),urldecode($v));
    }
    return $f;
}
class UploadFile{
    public $filename,$size,$file;
    function __construct($f){$this->filename=$f['name'];$this->size=$f['size'];$this->file=$f['tmp_name'];}
    function read($n){return file_get_contents($this->file,false,null,0,$n);}
    function close(){}
}
class Request{
    public $url,$state,$cookies,$client,$headers,$query_params,$method,$posted;
    function __construct(){
        $this->url=(object)['path'=>routePath()];
        $this->state=new stdClass;
        $this->cookies=new Bag($_COOKIE);
        $this->client=(object)['host'=>$_SERVER['REMOTE_ADDR']??'local'];
        $this->headers=new Bag;
        foreach($_SERVER as $k=>$v)if(str_starts_with($k,'HTTP_')||in_array($k,['CONTENT_LENGTH','CONTENT_TYPE']))$this->headers[strtolower(str_replace('_','-',preg_replace('/^HTTP_/','',$k)))]=$v;
        $this->query_params=parseForm($_SERVER['QUERY_STRING']??'');
        $this->method=$_SERVER['REQUEST_METHOD'];
    }
    function form($max_files=0,$max_fields=80,$max_part_size=65536){
        if($this->posted)return $this->posted;
        if(str_starts_with($this->headers['content-type']??'','application/x-www-form-urlencoded'))$f=parseForm(file_get_contents('php://input'));
        else {
            $f=new Form;
            foreach($_POST as $key=>$value)foreach((array)$value as $v){
                if(!is_string($v))throw new HttpFailure(422,'Invalid field.');
                $f->push($key,$v);
            }
        }
        if(count($f->entries)>$max_fields||count($_FILES)>$max_files)throw new HttpFailure(413,'Too many fields.');
        foreach($f->entries as [$k,$v])if(strlen($v)>$max_part_size||!mb_check_encoding($v))throw new HttpFailure(422,'Invalid or oversized form field.');
        foreach($_FILES as $k=>$file){
            if($file['error']===UPLOAD_ERR_NO_FILE)continue;
            if($file['error']!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']))throw new HttpFailure(413,'Upload failed. Check the file size.');
            $f->push($k,new UploadFile($file));
        }
        return $this->posted=$f;
    }
}
class HttpFailure extends RuntimeException{
    function __construct(public $status_code,public $detail){parent::__construct($detail,$status_code);}
}
class GoToPage extends RuntimeException{}
function pk_HTTPException($code,$detail){return new HttpFailure($code,$detail);}
function pk_RedirectTo($path='/login'){return new GoToPage($path);}
class Response{
    function __construct(public $body,public $status_code,public $headers,public $media_type){}
}
function pk_Response($content,$status_code=200,$headers=null,$media_type='text/plain; charset=utf-8'){return new Response($content,$status_code,$headers??new Bag,$media_type);}
function pk_JSONResponse($content,$status_code=200,$headers=null){
    // Only top-level response destinations are app URLs. Nested URLs can be user data.
    if ($content instanceof Bag || is_array($content)) {
        foreach (['location', 'url'] as $field) {
            if (is_string($content[$field] ?? null)) $content[$field] = siteUrl($content[$field]);
        }
    }
    return pk_Response(pk_json_dumps($content),$status_code,$headers,'application/json');
}
function pk_PlainTextResponse($content,$headers=null){return pk_Response($content,headers:$headers);}
function pk_FileResponse($path,$media_type){return pk_Response(file_get_contents($path),media_type:$media_type);}
function pk_RedirectResponse($url,$status_code=303){return pk_Response('',$status_code,new Bag(['Location'=>siteUrl($url)]));}
function dispatch($request){
    $path=$request->url->path;
    $task=str_starts_with($path,'/api/book-tasks/');
    if($task&&($request->headers['content-length']??0)>8388608)throw new HttpFailure(413,'Page too large.');
    if(!$task&&($request->headers['content-length']??0)>($path==='/rulebooks/upload'?524353536:262144))throw new HttpFailure(413,'This request is too large.');
    if(in_array($path,['/health','/api/health'],true)){
        connectDb()->query('SELECT 1');
        return pk_JSONResponse(['status'=>'ok','application'=>'Pathkeeper','version'=>'0.2.0','server'=>'PHP','database'=>'MySQL']);
    }
    $method=$request->method==='HEAD'?'GET':$request->method;
    if(preg_match('~^/api/book-tasks(?:/([a-f0-9]{32}))?$~D',$path,$m)&&in_array($method,['GET','POST']))return bookTasks($request,$m[1]??null);
    $routes=json_decode(file_get_contents(__DIR__.'/app/routes.json'),true);
    foreach($routes as [$verb,$pattern,$handler,$params]){
        if($verb!==$method)continue;
        $regex=preg_replace_callback('/\{(\w+)\}/',fn($m)=>'(?P<'.$m[1].'>'.($params[$m[1]]==='int'?'[0-9]+':'[^/]+').')',str_replace('.','\.',$pattern));
        if(!preg_match('~^'.$regex.'$~D',$path,$matches))continue;
        $args=[];
        foreach($params as $k=>$type){
            if($k==='db')$args[$k]=new Database;
            elseif($k==='request')$args[$k]=$request;
            elseif(isset($matches[$k])||isset($request->query_params[$k])){
                $v=$matches[$k]??$request->query_params[$k];
                if($type==='int'&&filter_var($v,FILTER_VALIDATE_INT)===false)throw new HttpFailure(422,'Invalid number.');
                $args[$k]=$type==='int'?(int)$v:$v;
            }
        }
        $result=$handler(...$args);
        return $result instanceof Response?$result:pk_JSONResponse($result);
    }
    throw new HttpFailure(404,'Page not found.');
}
function handleRequest($req){
    try{return dispatch($req);}
    catch(GoToPage $e){return pk_RedirectResponse($e->getMessage());}
    catch(HttpFailure $e){
        $path=$req->url->path;$ctx=$req->state->context??null;
        if($ctx)$ctx->db->rollback();
        if($path==='/rulebooks/upload' && $req->headers['accept']==='application/json'){
            return pk_JSONResponse(['detail'=>$e->detail],$e->status_code);
        }
        if(!$ctx||str_starts_with($path,'/api/')||str_ends_with($path,'/weapons'))return pk_JSONResponse(['detail'=>$e->detail],$e->status_code);
        return pk_templates_TemplateResponse($req,'error.html',new Bag(['user'=>null,'csrf'=>'','flash'=>null,'limited'=>false,'path'=>$path,'title'=>'Request could not be completed','status'=>$e->status_code,'detail'=>$e->detail]),$e->status_code);
    }
}
