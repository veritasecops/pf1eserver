<?php
date_default_timezone_set('UTC');
require __DIR__.'/vendor/autoload.php';
foreach(['paths','runtime','database','security','render','http','services','books'] as $module)require __DIR__."/$module.php";
foreach(glob(__DIR__.'/app/*.php') as $module)require $module;
