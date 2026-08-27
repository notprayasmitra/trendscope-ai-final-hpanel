<?php
require_once __DIR__.'/analytics.php';
class AlertEngine {
 public static function refresh(int $sid):void{
  DB::exec('DELETE FROM trendscope_alerts WHERE search_id=?',[$sid]);
  $sum=Analytics::summary($sid);$sent=Analytics::sentiments($sid);$posts=Analytics::topPosts($sid,1);$time=Analytics::timeline($sid);
  $sv=[];$total=0;foreach($sent as $x){$sv[$x['label']]=$x['value'];$total+=$x['value'];}
  $neg=($sv['negative']??0)/max(1,$total)*100;
  if($neg>=50)DB::exec('INSERT INTO trendscope_alerts(search_id,alert_type,message,severity) VALUES(?,?,?,?)',[$sid,'negative_sentiment','Negative sentiment is '.round($neg,1).'% of observed posts.','high']);
  if(($posts[0]['weighted_engagement']??0)>=10000)DB::exec('INSERT INTO trendscope_alerts(search_id,alert_type,message,severity) VALUES(?,?,?,?)',[$sid,'high_engagement','A post crossed 10K weighted engagement: @'.($posts[0]['username']??'unknown').'.','medium']);
  if(count($time)>=3){$vals=array_map('intval',array_column($time,'mentions'));$avg=array_sum(array_slice($vals,0,-1))/max(1,count($vals)-1);$last=end($vals);if($avg>0&&$last>=$avg*2)DB::exec('INSERT INTO trendscope_alerts(search_id,alert_type,message,severity) VALUES(?,?,?,?)',[$sid,'trend_spike','Latest period mentions are at least 2× the prior average.','medium']);}
 }
}
