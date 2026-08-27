<?php
if(!file_exists(__DIR__.'/../config.php')){header('Location: install.php');exit;}
$config=require __DIR__.'/../config.php';date_default_timezone_set($config['timezone']??'Asia/Kolkata');
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
require_once __DIR__.'/db.php';require_once __DIR__.'/helpers.php';require_once __DIR__.'/secrets.php';require_once __DIR__.'/auth.php';
