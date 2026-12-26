<?php
require dirname(__DIR__).'/bootstrap.php';
$pdo=connectDb();
if(!(int)$pdo->query("SELECT GET_LOCK(CONCAT('pk:',LEFT(DATABASE(),50)),0)")->fetchColumn())exit;
$pdo->exec("UPDATE email_deliveries SET status='unknown',detail='Delivery interrupted. Check provider activity before resending.',completed_at=UTC_TIMESTAMP() WHERE status='pending' AND purpose<>'test'");
for($i=0;$i<25&&processMail();$i++){}
foreach($pdo->query('SELECT book_id FROM rulebook_deletions LIMIT 25') as $record)rulebook_indexer__cleanup_one($record['book_id']);
$pdo->exec('DELETE FROM web_sessions WHERE expires_at<UTC_TIMESTAMP()');
$pdo->exec('DELETE FROM rate_limits WHERE window_start<UTC_TIMESTAMP()-INTERVAL 1 DAY');
