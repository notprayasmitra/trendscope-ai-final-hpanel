<?php
require_once __DIR__.'/http.php';
require_once __DIR__.'/sentiment.php';
require_once __DIR__.'/location.php';
require_once __DIR__.'/secrets.php';
require_once __DIR__.'/connector_tester.php';

class Collector {
 private SentimentEngine $sentiment;
 private LocationEngine $location;
 public function __construct(){ $this->sentiment=new SentimentEngine(); $this->location=new LocationEngine(); }

 private function insertAccount($platform,$pid,$username,$name='',$followers=0,$profileLocation=''){
  $existing=DB::one('SELECT id FROM trendscope_accounts WHERE platform=? AND platform_account_id=?',[$platform,(string)$pid]);
  if($existing){
   DB::exec('UPDATE trendscope_accounts SET username=?,display_name=?,followers=?,profile_location=? WHERE id=?',[$username,$name,$followers,$profileLocation,$existing['id']]);
   return (int)$existing['id'];
  }
  DB::exec('INSERT INTO trendscope_accounts(platform,platform_account_id,username,display_name,followers,profile_location) VALUES(?,?,?,?,?,?)',[$platform,(string)$pid,$username,$name,$followers,$profileLocation]);
  return DB::lastId();
 }

 private function insertPost($searchId,$platform,$platformPostId,$accountId,$text,$url,$published,$language,$likes=0,$comments=0,$shares=0,$reposts=0,$quotes=0,$views=0,$score=0,$location=null){
  $existing=DB::one('SELECT id FROM trendscope_posts WHERE platform=? AND platform_post_id=?',[$platform,(string)$platformPostId]);
  if($existing){
   $postId=(int)$existing['id']; DB::insertIgnoreSearchPost($searchId,$postId);
   DB::exec('INSERT INTO trendscope_engagement(post_id,likes,comments,shares,reposts,quotes,views,score) VALUES(?,?,?,?,?,?,?,?)',[$postId,$likes,$comments,$shares,$reposts,$quotes,$views,$score]);
   return $postId;
  }
  $s=$this->sentiment->analyze($text); if(!$location)$location=$this->location->infer($text);
  preg_match_all('/#[\p{L}\p{N}_]+/u',$text,$m); $hashtags=$m[0]??[];
  DB::exec('INSERT INTO trendscope_posts(platform,platform_post_id,account_id,text,post_url,published_at,language,location_name,location_region,location_country,latitude,longitude,location_source,location_confidence,sentiment_label,sentiment_score,sentiment_confidence,hashtags) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[
   $platform,(string)$platformPostId,$accountId,$text,$url,$published,$language,$location['name']??'',$location['region']??'',$location['country']??'',$location['lat']??null,$location['lng']??null,$location['source']??'',$location['confidence']??null,$s['label'],$s['score'],$s['confidence'],json_encode($hashtags,JSON_UNESCAPED_UNICODE)
  ]);
  $postId=DB::lastId(); DB::insertIgnoreSearchPost($searchId,$postId);
  DB::exec('INSERT INTO trendscope_engagement(post_id,likes,comments,shares,reposts,quotes,views,score) VALUES(?,?,?,?,?,?,?,?)',[$postId,$likes,$comments,$shares,$reposts,$quotes,$views,$score]);
  return $postId;
 }

 public function collect(int $searchId,array $search):array{
  $platforms=json_decode($search['platforms'],true)?:[]; $results=[];
  foreach($platforms as $p){
   try{
    $results[$p]=match($p){
     'youtube'=>$this->youtube($searchId,$search),
     'x'=>$this->x($searchId,$search),
     'instagram'=>$this->instagram($searchId,$search),
     'facebook'=>$this->facebook($searchId,$search),
     'reddit'=>$this->reddit($searchId,$search),
     'news'=>$this->gdelt($searchId,$search),
     'rss'=>$this->rss($searchId,$search),
     'demo'=>$this->demo($searchId,$search),
     default=>['count'=>0,'status'=>'Connector requires approved API/access or CSV import']
    };
   }catch(Throwable $e){$results[$p]=['count'=>0,'status'=>'error','message'=>$e->getMessage()];}
  }
  return $results;
 }

 private function youtube($searchId,$s){
  $key=secret_setting('youtube_api_key'); if(!$key)return ['count'=>0,'status'=>'API key not configured'];
  $queryText=trim($s['keyword'].' '.($s['location_filter']??''));$q=urlencode($queryText); $after=urlencode(gmdate('c',strtotime($s['start_date'].' 00:00:00'))); $before=urlencode(gmdate('c',strtotime($s['end_date'].' 23:59:59')));
  $langParam='';if(($s['language_filter']??'')==='English')$langParam='&relevanceLanguage=en';elseif(($s['language_filter']??'')==='Hindi')$langParam='&relevanceLanguage=hi';
  $url="https://www.googleapis.com/youtube/v3/search?part=snippet&type=video&maxResults=50&q=$q&publishedAfter=$after&publishedBefore=$before".$langParam."&key=".urlencode($key);
  $j=http_json($url); $ids=[]; foreach($j['items']??[] as $it)if(!empty($it['id']['videoId']))$ids[]=$it['id']['videoId'];
  if(!$ids)return ['count'=>0,'status'=>'ok'];
  $stats=http_json('https://www.googleapis.com/youtube/v3/videos?part=snippet,statistics&id='.urlencode(implode(',',$ids)).'&key='.urlencode($key)); $count=0;
  foreach($stats['items']??[] as $it){
   $sn=$it['snippet'];$st=$it['statistics']??[];
   $aid=$this->insertAccount('youtube',$sn['channelId']??'', $sn['channelTitle']??'', $sn['channelTitle']??'');
   $text=($sn['title']??'').' '.($sn['description']??'');
   $this->insertPost($searchId,'youtube',$it['id'],$aid,$text,'https://www.youtube.com/watch?v='.$it['id'],$sn['publishedAt']??date('c'),$sn['defaultAudioLanguage']??$sn['defaultLanguage']??'',(int)($st['likeCount']??0),(int)($st['commentCount']??0),0,0,0,(int)($st['viewCount']??0));
   $count++;
  }
  return ['count'=>$count,'status'=>'ok'];
 }

 private function x($searchId,$s){
  $token=secret_setting('x_bearer_token'); if(!$token)return ['count'=>0,'status'=>'Bearer token not configured'];
  $queryText=trim($s['keyword'].' '.($s['location_filter']??''));
  $langOp='';if(($s['language_filter']??'')==='English')$langOp=' lang:en';elseif(($s['language_filter']??'')==='Hindi')$langOp=' lang:hi';
  $q=urlencode($queryText.' -is:retweet'.$langOp);
  $minRecent=strtotime('-7 days +2 minutes');$requestedStart=strtotime($s['start_date'].' 00:00:00');$requestedEnd=strtotime($s['end_date'].' 23:59:00');
  $start=max($minRecent,$requestedStart);$end=min(time()-20,$requestedEnd);
  $range='';if($start<$end){$range='&start_time='.urlencode(gmdate('Y-m-d\TH:i:s\Z',$start)).'&end_time='.urlencode(gmdate('Y-m-d\TH:i:s\Z',$end));}
  $url='https://api.x.com/2/tweets/search/recent?max_results=100&query='.$q.$range.'&tweet.fields=author_id,created_at,public_metrics,lang,geo&expansions=author_id,geo.place_id&user.fields=username,name,public_metrics,location&place.fields=full_name,country,country_code,geo';
  $j=http_json($url,['Authorization: Bearer '.$token]);$users=[];$places=[];
  foreach($j['includes']['users']??[] as $u)$users[$u['id']]=$u; foreach($j['includes']['places']??[] as $p)$places[$p['id']]=$p; $count=0;
  foreach($j['data']??[] as $t){
   $u=$users[$t['author_id']]??[];$aid=$this->insertAccount('x',$t['author_id']??'', $u['username']??('user_'.$t['author_id']),$u['name']??'',(int)($u['public_metrics']['followers_count']??0),$u['location']??'');
   $pm=$t['public_metrics']??[];$loc=null;$pid=$t['geo']['place_id']??'';
   if($pid&&isset($places[$pid])){$p=$places[$pid];$loc=['name'=>$p['full_name']??'','region'=>'','country'=>$p['country']??'','lat'=>null,'lng'=>null,'source'=>'platform','confidence'=>1];}
   $url='https://x.com/'.($u['username']??'i').'/status/'.$t['id'];
   $this->insertPost($searchId,'x',$t['id'],$aid,$t['text']??'',$url,$t['created_at']??date('c'),$t['lang']??'',(int)($pm['like_count']??0),(int)($pm['reply_count']??0),0,(int)($pm['retweet_count']??0),(int)($pm['quote_count']??0),(int)($pm['impression_count']??0),0,$loc);
   $count++;
  }
  return ['count'=>$count,'status'=>'ok'];
 }

 private function metaBase():string{
  $v=trim(setting('meta_graph_version','v26.0'));if(!preg_match('/^v\d+\.\d+$/',$v))$v='v26.0';return 'https://graph.facebook.com/'.$v;
 }

 private function instagramHashtags(string $keyword):array{
  $kw=mb_strtolower(trim($keyword));$compact=preg_replace('/[^\p{L}\p{N}_]+/u','',$kw);$variants=[];
  if($compact!=='')$variants[]=$compact;
  $noWaste=preg_replace('/\s+/u','',$kw);$noWaste=preg_replace('/[^\p{L}\p{N}_]+/u','',$noWaste);if($noWaste!==''&&!in_array($noWaste,$variants,true))$variants[]=$noWaste;
  return array_slice(array_values(array_unique($variants)),0,3);
 }

 private function instagram($searchId,$s){
  $token=secret_setting('instagram_access_token')?:secret_setting('meta_access_token');$uid=trim(setting('instagram_ig_user_id'));
  if(!$token||!$uid)return ['count'=>0,'status'=>'Instagram Professional Account ID / approved Meta token not configured'];
  $base=$this->metaBase();$count=0;$seen=[];$tags=$this->instagramHashtags($s['keyword']);
  if(!$tags)return ['count'=>0,'status'=>'No valid hashtag could be generated from keyword'];
  foreach($tags as $tag){
   $lookup=http_json($base.'/ig_hashtag_search?user_id='.urlencode($uid).'&q='.urlencode(ltrim($tag,'#')).'&access_token='.urlencode($token));
   $hid=$lookup['data'][0]['id']??'';if(!$hid)continue;
   foreach(['recent_media','top_media'] as $edge){
    $fields='id,caption,comments_count,like_count,media_type,permalink,timestamp,username';
    try{$j=http_json($base.'/'.rawurlencode($hid).'/'.$edge.'?user_id='.urlencode($uid).'&fields='.urlencode($fields).'&limit=10&access_token='.urlencode($token));}
    catch(Throwable $e){
     // Some approved access scopes do not expose username. Retry with conservative fields.
     $fields='id,caption,comments_count,like_count,media_type,permalink,timestamp';
     $j=http_json($base.'/'.rawurlencode($hid).'/'.$edge.'?user_id='.urlencode($uid).'&fields='.urlencode($fields).'&limit=10&access_token='.urlencode($token));
    }
    foreach($j['data']??[] as $m){
     $id=(string)($m['id']??'');if($id===''||isset($seen[$id]))continue;$seen[$id]=1;
     $text=trim((string)($m['caption']??''));if($text===''||mb_stripos(mb_strtolower($text),mb_strtolower($s['keyword']))===false){
      // Hashtag media may still be relevant even when punctuation/spacing differs; tag lookup itself is observed evidence.
      if(mb_stripos(preg_replace('/[^\p{L}\p{N}]+/u','',mb_strtolower($text)),preg_replace('/[^\p{L}\p{N}]+/u','',mb_strtolower($s['keyword'])))===false)continue;
     }
     $ts=strtotime($m['timestamp']??'')?:time();$start=strtotime($s['start_date'].' 00:00:00');$end=strtotime($s['end_date'].' 23:59:59');if($ts<$start||$ts>$end)continue;
     $username=trim((string)($m['username']??''));if($username==='')$username='instagram_public_media';
     $aid=$this->insertAccount('instagram',$username,$username,$username);
     $this->insertPost($searchId,'instagram',$id,$aid,$text,$m['permalink']??'',date('c',$ts),'',(int)($m['like_count']??0),(int)($m['comments_count']??0),0,0,0,0);
     $count++;
    }
   }
  }
  return ['count'=>$count,'status'=>'ok','message'=>'Collected from approved Instagram hashtag/public-content endpoints.'];
 }

 private function facebook($searchId,$s){
  $token=secret_setting('facebook_access_token')?:secret_setting('meta_access_token');if(!$token)return ['count'=>0,'status'=>'Facebook/Meta access token not configured'];
  $pages=ConnectorTester::pageIds();if(!$pages)return ['count'=>0,'status'=>'Add Facebook Page IDs/usernames to monitor in Settings'];
  $base=$this->metaBase();$count=0;$needle=mb_strtolower($s['keyword']);$since=strtotime($s['start_date'].' 00:00:00');$until=strtotime($s['end_date'].' 23:59:59');
  foreach(array_slice($pages,0,50) as $page){
   try{$info=http_json($base.'/'.rawurlencode($page).'?fields=id,name,location,fan_count&access_token='.urlencode($token));}
   catch(Throwable $e){$info=http_json($base.'/'.rawurlencode($page).'?fields=id,name&access_token='.urlencode($token));}
   $pid=(string)($info['id']??$page);$name=(string)($info['name']??$page);$ploc='';if(!empty($info['location'])&&is_array($info['location']))$ploc=implode(', ',array_filter([$info['location']['city']??'',$info['location']['state']??'',$info['location']['country']??'']));
   $aid=$this->insertAccount('facebook',$pid,$name,$name,(int)($info['fan_count']??0),$ploc);
   $fields='id,message,created_time,permalink_url,shares,comments.limit(0).summary(true),reactions.limit(0).summary(true)';
   $url=$base.'/'.rawurlencode($pid).'/posts?fields='.urlencode($fields).'&limit=100&since='.$since.'&until='.$until.'&access_token='.urlencode($token);
   $pagesFetched=0;
   while($url && $pagesFetched<3){
    $j=http_json($url);$pagesFetched++;
    foreach($j['data']??[] as $post){
     $text=trim((string)($post['message']??''));if($text===''||mb_stripos(mb_strtolower($text),$needle)===false)continue;
     $comments=(int)($post['comments']['summary']['total_count']??0);$reactions=(int)($post['reactions']['summary']['total_count']??0);$shares=(int)($post['shares']['count']??0);
     $this->insertPost($searchId,'facebook',$post['id'],$aid,$text,$post['permalink_url']??'',$post['created_time']??date('c'),'',$reactions,$comments,$shares,0,0,0);
     $count++;
    }
    $url=$j['paging']['next']??null;
   }
  }
  return ['count'=>$count,'status'=>'ok','message'=>'Searched configured Facebook Pages available to the approved token.'];
 }

 private function reddit($searchId,$s){
  try{[$token,$ua]=ConnectorTester::redditToken();}catch(Throwable $e){return ['count'=>0,'status'=>$e->getMessage()];}
  $q=trim($s['keyword'].' '.($s['location_filter']??''));$url='https://oauth.reddit.com/search?q='.urlencode($q).'&sort=new&limit=100&type=link&raw_json=1';
  $j=http_json($url,['Authorization: Bearer '.$token,'User-Agent: '.$ua]);$count=0;$start=strtotime($s['start_date'].' 00:00:00');$end=strtotime($s['end_date'].' 23:59:59');
  foreach($j['data']['children']??[] as $child){$d=$child['data']??[];$ts=(int)($d['created_utc']??0);if(!$ts||$ts<$start||$ts>$end)continue;
   $author=(string)($d['author']??'[deleted]');$aid=$this->insertAccount('reddit',$author,$author,$author,0,'');$text=trim(($d['title']??'').' '.($d['selftext']??'').' '.($d['subreddit_name_prefixed']??''));
   $this->insertPost($searchId,'reddit',$d['id']??sha1($text.$ts),$aid,$text,'https://www.reddit.com'.($d['permalink']??''),date('c',$ts),'',(int)($d['ups']??max(0,(int)($d['score']??0))),(int)($d['num_comments']??0),0,0,0,0,(int)($d['score']??0));$count++;
  }
  return ['count'=>$count,'status'=>'ok','message'=>'Collected via approved Reddit Data API OAuth access.'];
 }

 private function gdelt($searchId,$s){
  $queryText=trim($s['keyword'].' '.($s['location_filter']??''));$q=urlencode($queryText);$start=gmdate('YmdHis',strtotime($s['start_date'].' 00:00:00'));$end=gmdate('YmdHis',strtotime($s['end_date'].' 23:59:59'));
  $url='https://api.gdeltproject.org/api/v2/doc/doc?query='.$q.'&mode=artlist&maxrecords=75&format=json&sort=datedesc&startdatetime='.$start.'&enddatetime='.$end;
  $j=http_json($url);$count=0;
  foreach($j['articles']??[] as $a){
   $domain=$a['domain']??(parse_url($a['url']??'',PHP_URL_HOST)?:'news');$aid=$this->insertAccount('news',$domain,$domain,$domain);
   $id=sha1(($a['url']??'').($a['seendate']??''));$text=($a['title']??'').' '.($a['sourceCountry']??'');
   $loc=!empty($a['sourceCountry'])?['name'=>$a['sourceCountry'],'region'=>'','country'=>$a['sourceCountry'],'lat'=>null,'lng'=>null,'source'=>'publisher_country','confidence'=>.65]:null;
   $this->insertPost($searchId,'news',$id,$aid,$text,$a['url']??'',$a['seendate']??date('c'),$a['language']??'',0,0,0,0,0,0,0,$loc);$count++;
  }
  return ['count'=>$count,'status'=>'ok'];
 }


 private function rss($searchId,$s){
  $feeds=preg_split('/\r?\n/',trim(setting('rss_feeds')),-1,PREG_SPLIT_NO_EMPTY);if(!$feeds)return ['count'=>0,'status'=>'No RSS feeds configured'];
  $count=0;$needle=mb_strtolower($s['keyword']);
  foreach(array_slice($feeds,0,20) as $feed){
   $feed=trim($feed);if(!filter_var($feed,FILTER_VALIDATE_URL))continue;
   $raw=http_text($feed,[],10);if(!$raw)continue;$xml=@simplexml_load_string($raw,'SimpleXMLElement',LIBXML_NOCDATA);if(!$xml)continue;
   $items=[];
   if(isset($xml->channel->item))$items=$xml->channel->item;elseif(isset($xml->entry))$items=$xml->entry;
   foreach($items as $item){
    $title=(string)($item->title??'');$desc=(string)($item->description??$item->summary??$item->content??'');$text=trim(strip_tags($title.' '.$desc));
    if(mb_stripos(mb_strtolower($text),$needle)===false)continue;
    $link='';if(isset($item->link)){if($item->link->attributes()&&isset($item->link->attributes()['href']))$link=(string)$item->link->attributes()['href'];else$link=(string)$item->link;}
    $published=(string)($item->pubDate??$item->published??$item->updated??date('c'));$ts=strtotime($published)?:time();
    $start=strtotime($s['start_date'].' 00:00:00');$end=strtotime($s['end_date'].' 23:59:59');if($ts<$start||$ts>$end)continue;
    $host=parse_url($feed,PHP_URL_HOST)?:'rss';$aid=$this->insertAccount('rss',$host,$host,$host);
    $id=sha1($link.$title.$published);$this->insertPost($searchId,'rss',$id,$aid,$text,$link,date('c',$ts),'',0,0,0,0,0,0);$count++;
   }
  }
  return ['count'=>$count,'status'=>'ok'];
 }

 private function demo($searchId,$s){
  $keyword=$s['keyword'];$samples=[
   ['EcoPolicyIndia','x',"Great progress on $keyword recycling and responsible collection in Delhi. #Sustainability #EWaste",820,74,0,210,31,24000,'Delhi'],
   ['GreenCampus','x',"Concern remains about unsafe $keyword disposal. More awareness is needed in Hamirpur. #EWaste",460,123,0,340,22,18000,'Hamirpur'],
   ['CircularIndia','youtube',"How India can improve $keyword collection through circular economy and EPR",2100,310,0,0,0,87000,'India'],
   ['HimachalEco','news',"Himachal Pradesh institutions strengthen $keyword inventory and recycling systems",0,0,0,0,0,0,'Himachal Pradesh'],
   ['TechForGood','x',"Excellent $keyword collection drive: repair, reuse and recycle electronics responsibly in Chandigarh",1500,180,0,530,80,55000,'Chandigarh'],
   ['PublicVoice','x',"Poor enforcement and illegal dumping make $keyword pollution a serious problem in Mumbai",990,410,0,650,95,72000,'Mumbai'],
   ['RecycleNow','youtube',"E-waste recycling explained: safe disposal, batteries and producer responsibility",3400,680,0,0,0,210000,'Delhi'],
   ['CampusNews','news',"NIT Hamirpur hosts discussion on $keyword audit and unique ID inventory management",0,0,0,0,0,0,'Hamirpur']
  ];
  $count=0;$base=strtotime($s['end_date'].' 18:00:00');
  for($i=0;$i<32;$i++){
   $a=$samples[$i%count($samples)];[$user,$p,$text,$likes,$comments,$shares,$reposts,$quotes,$views,$locname]=$a;
   $aid=$this->insertAccount($p,'demo-'.$p.'-'.$user,$user,$user,800+(($i+1)*1137),$locname);
   $published=date('c',$base-($i*14400));$id='demo-'.sha1($searchId.'-'.$i.'-'.$keyword);
   $loc=$this->location->infer($locname);
   $this->insertPost($searchId,$p,$id,$aid,$text.' '.($i%3===0?'#CircularEconomy':''),'#',$published,'en',$likes+(($i*37)%350),$comments+(($i*11)%65),$shares,$reposts+(($i*17)%120),$quotes,$views+(($i*431)%13000),0,$loc);$count++;
  }
  return ['count'=>$count,'status'=>'ok','message'=>'Sample records generated'];
 }
}
