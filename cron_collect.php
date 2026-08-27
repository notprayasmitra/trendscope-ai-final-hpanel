<?php
// hPanel PHP cron target. Recommended hourly/daily according to API quota.
require __DIR__.'/includes/bootstrap.php';require_once __DIR__.'/includes/collector.php';require_once __DIR__.'/includes/alerts.php';
$rows=DB::all('SELECT * FROM trendscope_searches WHERE monitor_enabled=1 ORDER BY id DESC LIMIT 20');
foreach($rows as $s){
 try{$s['start_date']=date('Y-m-d',strtotime('-1 day'));$s['end_date']=date('Y-m-d');(new Collector())->collect((int)$s['id'],$s);AlertEngine::refresh((int)$s['id']);echo '['.date('c').'] #'.$s['id'].' '.$s['keyword']." OK\n";}
 catch(Throwable $e){echo '['.date('c').'] #'.$s['id'].' ERROR '.$e->getMessage()."\n";}
}
