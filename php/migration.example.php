<?php
// Use a SELECT-only account on a restored copy or a trusted local tunnel.
return [
    'dsn'=>'mysql:host=127.0.0.1;port=3307;dbname=pf1eserver;charset=utf8mb4',
    'user'=>'pathkeeper_export',
    'password'=>'',
    'source_key'=>'', // original PF_ENCRYPTION_KEY
    'rulebooks'=>'/private/backup/storage/rulebooks',
    'public_base_url'=>'https://www.yonkovator.com/pathkeeper',
];
