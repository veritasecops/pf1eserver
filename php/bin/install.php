<?php
require dirname(__DIR__).'/bootstrap.php';
$db=new Database;
if($db->pdo->query('SHOW TABLES')->fetchColumn()!==false){fwrite(STDERR,"Installation requires an empty database.\n");exit(1);}
foreach(explode(';',file_get_contents(dirname(__DIR__).'/schema.sql')) as $statement)if(trim($statement)!=='')$db->pdo->exec($statement);
if(($argv[1]??"")==="--schema-only")exit("Empty schema created. Run the migration before serving requests.\n");
$db->add(recordOf('Guard',id:1));
$db->add(recordOf('EmailConfiguration',id:1));
$db->add(recordOf('RuleCatalog',id:1,data:dataset('catalog')));
$db->commit();
echo "Pathkeeper installed.\n";
