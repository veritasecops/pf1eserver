<?php
// The output contains secrets. Write into an exclusive directory outside the application.
require dirname(__DIR__).'/bootstrap.php';
umask(0077);
$root=dirname(__DIR__);
$base=realpath($argv[1]??'');
if($argc!==2||!$base||!is_dir($base)||str_starts_with($base.'/',$root.'/')){
    fwrite(STDERR,"Pass an existing private backup directory outside this application.\n");exit(1);
}
$dest=$base.'/pathkeeper-'.gmdate('Ymd-His');
if(!mkdir($dest,0700))exit(1);
function copyPrivate($from,$to){
    if(!copy($from,$to)||hash_file('sha256',$from)!==hash_file('sha256',$to))throw new RuntimeException('Copy verification failed.');
}
function writeSql($file,$sql){if(fwrite($file,$sql)!==strlen($sql))throw new RuntimeException('Backup write failed.');}
copyPrivate($root.'/config.php',$dest.'/config.php');
$sql=file_get_contents($root.'/schema.sql');
$file=fopen($dest.'/database.sql.partial','xb');
writeSql($file,"SET NAMES utf8mb4;\n".$sql."\nSTART TRANSACTION;\n");
$pdo=connectDb();
$pdo->setAttribute(PHP_VERSION_ID>=80400?Pdo\Mysql::ATTR_USE_BUFFERED_QUERY:PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
$pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
$pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
preg_match_all('/^CREATE TABLE (\w+)/m',$sql,$matches);
$schema=array_column(json_decode(file_get_contents($root.'/app/schema.json'),true),'cols','table');
foreach($matches[1] as $table){
    if(in_array($table,['web_sessions','rate_limits']))continue;
    $rows=$pdo->query("SELECT * FROM `$table`");
    while($row=$rows->fetch(PDO::FETCH_ASSOC)){
        $values=[];
        foreach($row as $column=>$v){
            $hex="X'".bin2hex((string)$v)."'";
            $values[]=$v===null?'NULL':($schema[$table][$column][0]==='BLOB'?$hex:"CONVERT($hex USING utf8mb4)");
        }
        writeSql($file,"INSERT INTO `$table` (`".implode('`,`',array_keys($row))."`) VALUES (".implode(',',$values).");\n");
    }
    $rows->closeCursor();
}
$pdo->exec('ROLLBACK');
writeSql($file,"COMMIT;\n");
if(!fclose($file))exit(1);
if(is_dir($root.'/storage')){
    if(!mkdir($dest."/storage",0700))exit(1);
    $files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/storage',FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST);
    foreach($files as $source){
        if($source->isLink())throw new RuntimeException('Unexpected storage symlink.');
        $out=$dest.substr($source->getPathname(),strlen($root));
        if($source->isDir()){if(!mkdir($out,0700))exit(1);}
        else copyPrivate($source->getPathname(),$out);
    }
}
if(!rename($dest.'/database.sql.partial',$dest.'/database.sql'))exit(1);
echo "Private backup created in $dest\n";
