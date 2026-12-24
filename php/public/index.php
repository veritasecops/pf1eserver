<?php
if(PHP_SAPI==='cli-server'&&preg_match('~^/static/[a-zA-Z0-9_./-]+$~',explode('?',$_SERVER['REQUEST_URI'])[0])&&!str_contains($_SERVER['REQUEST_URI'],'..'))return false;
ini_set('display_errors','0');
ini_set('zend.exception_ignore_args','1');
require dirname(__DIR__).'/bootstrap.php';
$request=new Request;
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; worker-src 'self'; font-src 'self' blob: data:; style-src 'self'; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
header('Cache-Control: no-store');
try{
    $response=handleRequest($request);
    $state=$request->state;
    if(isset($state->issue_cookie)||isset($state->clear_cookie)){
        setcookie('pathkeeper_php',$state->issue_cookie??'',['expires'=>isset($state->clear_cookie)?1:time()+$state->cookie_lifetime,'secure'=>pk_settings()->secure_cookies,'httponly'=>true,'samesite'=>'Lax','path'=>sitePrefix() ?: '/']);
    }
    http_response_code($response->status_code);
    header('Content-Type: '.$response->media_type);
    foreach(pairs($response->headers) as $name=>$value)header("$name: $value");
    if($request->method!=='HEAD'){if(is_resource($response->body))fpassthru($response->body);else echo $response->body;}
}catch(Throwable $error){
    error_log($error::class.' in '.$error->getFile().':'.$error->getLine()."\n".$error->getTraceAsString());
    http_response_code(500);
    echo 'The server could not complete this request. Check the service log.';
}
