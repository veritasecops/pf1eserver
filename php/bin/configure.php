<?php
$dir=dirname(__DIR__);
umask(0077);
$path=$dir.'/config.php';
if(file_exists($path))exit("Existing config.php left unchanged.\n");
$cfg=require $dir.'/config.example.php';
$cfg['key']=base64_encode(random_bytes(32));
$f=fopen($path,'x');
if(!$f)exit(1);
fwrite($f,"<?php\nreturn ".var_export($cfg,true).";\n");
fclose($f);
echo "Edit config.php to set the database DSN, username and password. Keep the generated key private.\n";
