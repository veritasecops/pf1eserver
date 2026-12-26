<?php
// One-way, read-only export of the current Pathkeeper schema. Never merge accounts by name.
ini_set('zend.exception_ignore_args','1');
require dirname(__DIR__).'/bootstrap.php';
$apply=($argv[1]??'')==='--apply';
if(!$apply&&($argv[1]??'')!=='--check')exit("Usage: php bin/migrate.php --check | --apply\n");
$root=dirname(__DIR__);
$source=require $root.'/migration.php';
function legacyBytes($encoded){
    $bytes=base64_decode(strtr($encoded,'-_','+/'),true);
    if($bytes===false)throw new RuntimeException('Invalid legacy key or token encoding.');
    return $bytes;
}
function rewrapSecret($token,$key){
    $data=legacyBytes($token);
    if(strlen($data)<73||ord($data[0])!==128||
        !hash_equals(substr($data,-32),hash_hmac('sha256',substr($data,0,-32),substr($key,0,16),true)))
        throw new RuntimeException('Secret authentication failed. Verify the original PF_ENCRYPTION_KEY.');
    $plain=openssl_decrypt(substr($data,25,-32),'aes-128-cbc',substr($key,16),OPENSSL_RAW_DATA,substr($data,9,16));
    if($plain===false)throw new RuntimeException('Unreadable encrypted field.');
    $new=security__encrypt($plain);
    if(!hash_equals($plain,security__decrypt($new)))throw new RuntimeException('Secret conversion failed.');
    return $new;
}
$secretColumns=['users'=>['totp_secret','pending_totp'],'email_configuration'=>['brevo_key','smtp_password'],'email_outbox'=>['encrypted_body']];
$created=[];$target=null;$table='configuration';
try{
    $key=legacyBytes($source['source_key']);
    if(strlen($key)!==32)throw new RuntimeException('Set the original PF_ENCRYPTION_KEY in migration.php.');
    $origin=notifications__normalize_base_url($source['public_base_url']);
    if(!$origin)throw new RuntimeException('Set the destination public base URL.');
    if($source['dsn']===pk_settings()->dsn)throw new RuntimeException('Source and target must differ.');
    $old=new PDO($source['dsn'],$source['user'],$source['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,(PHP_VERSION_ID>=80400?Pdo\Mysql::ATTR_USE_BUFFERED_QUERY:PDO::MYSQL_ATTR_USE_BUFFERED_QUERY)=>false]);
    $old->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $old->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
    $target=connectDb();
    $schema=json_decode(file_get_contents($root.'/app/schema.json'),true,flags:JSON_THROW_ON_ERROR);
    $columns=array_column($schema,'cols','table');
    preg_match_all('/^CREATE TABLE (\w+)/m',file_get_contents($root.'/schema.sql'),$matches);
    $tables=$matches[1];
    if(count($tables)!==count($schema))throw new RuntimeException('Incomplete destination schema.');
    $target->beginTransaction();
    foreach($tables as $table){
        if($target->query("SELECT 1 FROM `$table` LIMIT 1 FOR UPDATE")->fetchColumn()!==false)
            throw new RuntimeException('Target must be empty. Create a separate cutover database with install.php --schema-only.');
    }
    foreach($tables as $table){
        if(in_array($table,['web_sessions','rate_limits','rulebook_deletions']))continue;
        $keys=array_keys($columns[$table]);
        $fields='`'.implode('`,`',$keys).'`';
        $read=$old->query("SELECT $fields FROM `$table`");
        $marks=implode(',',array_fill(0,count($keys),'?'));
        $write=$target->prepare("INSERT INTO `$table` ($fields) VALUES ($marks)");
        $n=0;
        while($row=$read->fetch(PDO::FETCH_ASSOC)){
            foreach($secretColumns[$table]??[] as $k)if($row[$k]!==null&&$row[$k]!=='')$row[$k]=rewrapSecret($row[$k],$key);
            if($table==='email_configuration')$row['public_base_url']=$origin;
            if($table==='rulebooks'){
                $id=$row['id'];$dir=bookDir($id);
                if(file_exists($dir))throw new RuntimeException("Destination rulebook folder already exists for $id.");
                if($apply){
                    if(!mkdir($dir,0700,true))throw new RuntimeException('Cannot create rulebook storage.');
                    $created[]=$id;
                }
                foreach(['book.pdf','cover.png'] as $file){
                    $src=$source['rulebooks']."/$id/$file";
                    if(!is_file($src)||!is_readable($src))throw new RuntimeException("Missing source file for $id/$file.");
                    if($apply&&(!copy($src,"$dir/$file")||hash_file('sha256',$src)!==hash_file('sha256',"$dir/$file")))throw new RuntimeException("File verification failed for $id.");
                }
            }
            foreach($row as $k=>$v)if($v!==null&&$columns[$table][$k][0]==='JSON')json_decode($v,false,512,JSON_THROW_ON_ERROR);
            $write->execute(array_values($row));$n++;
        }
        $read->closeCursor();
        $actual=(int)$target->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        if($actual!==$n)throw new RuntimeException('Row count mismatch.');
        echo "$table  $n\n";
    }
    foreach(['rule_catalog','email_configuration','transaction_guards'] as $table)
        if(!$target->query("SELECT 1 FROM `$table` WHERE id=1")->fetchColumn())throw new RuntimeException('Required application defaults are missing.');
    // Preserve the last published search generation until replacement images are ready.
    $target->exec("DELETE p FROM rulebook_pages p LEFT JOIN rulebook_indexes i ON i.book_id=p.book_id WHERE i.active_generation IS NULL OR p.generation<>i.active_generation");
    $target->exec("UPDATE rulebook_indexes SET generation=REPLACE(UUID(),'-',''), status='queued', completed_pages=0,total_pages=0,failed_pages=0,attempts=0,lease_token=NULL,lease_until=NULL,retry_at=UTC_TIMESTAMP(),error=''");
    $target->exec("INSERT INTO rulebook_indexes (book_id,generation,status,completed_pages,total_pages,failed_pages,attempts,retry_at,force_ocr,pipeline_version,error) SELECT id,REPLACE(UUID(),'-',''),'queued',0,0,0,0,UTC_TIMESTAMP(),0,1,'' FROM rulebooks WHERE id NOT IN (SELECT book_id FROM rulebook_indexes)");
    $old->exec('ROLLBACK');
    if($apply){$target->commit();echo "Migration committed. Sign in and open Manage rulebooks.\n";}
    else{$target->rollBack();echo "Checks passed. Test inserts rolled back.\n";}
}catch(Throwable $e){
    $safeToClean=$target&&$target->inTransaction();
    if($safeToClean){$target->rollBack();foreach($created as $id)removeBookFiles($id);}
    $message=$e instanceof PDOException?'Database error '.$e->getCode().'. Check credentials, table compatibility, permissions and packet size.':$e->getMessage();
    fwrite(STDERR,"Migration stopped at $table. $message\n");exit(1);
}
