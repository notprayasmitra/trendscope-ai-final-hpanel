<?php
class TopicEngine {
 private array $stop=['the','and','for','with','this','that','from','your','about','into','are','was','were','have','has','had','will','would','could','should','our','their','they','you','its','not','but','more','new','today','india','indian','https','http','www','com','how','what','when','where','why','who','a','an','to','of','in','on','at','is','be','as','or','by','it','we'];
 public function extract(int $sid,string $keyword):array{
  $rows=DB::all('SELECT p.text FROM trendscope_search_posts sp JOIN trendscope_posts p ON p.id=sp.post_id WHERE sp.search_id=?',[$sid]);$c=[];$kw=mb_strtolower($keyword);
  foreach($rows as $r){$txt=mb_strtolower(strip_tags($r['text']));$tokens=preg_split('/[^\p{L}\p{N}]+/u',$txt,-1,PREG_SPLIT_NO_EMPTY);foreach($tokens as $t){if(mb_strlen($t)<3||in_array($t,$this->stop,true)||mb_stripos($kw,$t)!==false)continue;$c[$t]=($c[$t]??0)+1;}}
  arsort($c);return array_slice($c,0,30,true);
 }
}
