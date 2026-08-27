<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/connector_tester.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: settings.php');exit;}
try{verify_csrf();$c=preg_replace('/[^a-z]/','',strtolower($_POST['connector']??''));$r=ConnectorTester::test($c);flash($r['ok']?'success':'error',$r['message']);}
catch(Throwable $e){flash('error',ucfirst($_POST['connector']??'Connector').': '.$e->getMessage());}
header('Location: settings.php#'.urlencode($_POST['connector']??''));exit;
