<?php
require_once __DIR__.'/http.php';
require_once __DIR__.'/secrets.php';

class ConnectorTester {
 public static function test(string $name): array {
  return match($name){
   'youtube'=>self::youtube(), 'x'=>self::x(), 'instagram'=>self::instagram(),
   'facebook'=>self::facebook(), 'reddit'=>self::reddit(), 'news'=>self::news(), 'rss'=>self::rss(),
   default=>['ok'=>false,'message'=>'Unknown connector']
  };
 }
 private static function youtube():array{
  $key=secret_setting('youtube_api_key');if(!$key)return ['ok'=>false,'message'=>'Add a YouTube API key first.'];
  $j=http_json('https://www.googleapis.com/youtube/v3/search?part=snippet&type=video&maxResults=1&q='.urlencode('environment').'&key='.urlencode($key));
  return ['ok'=>isset($j['items']),'message'=>'YouTube Data API connection successful.'];
 }
 private static function x():array{
  $t=secret_setting('x_bearer_token');if(!$t)return ['ok'=>false,'message'=>'Add an X Bearer Token first.'];
  $j=http_json('https://api.x.com/2/tweets/search/recent?query='.urlencode('environment -is:retweet').'&max_results=10&tweet.fields=created_at',['Authorization: Bearer '.$t]);
  return ['ok'=>isset($j['data'])||isset($j['meta']),'message'=>'X API connection successful. Search availability still depends on your X plan/credits.'];
 }
 private static function instagram():array{
  $token=secret_setting('instagram_access_token')?:secret_setting('meta_access_token');$uid=trim(setting('instagram_ig_user_id'));
  if(!$token||!$uid)return ['ok'=>false,'message'=>'Add Instagram Professional Account ID and an approved Meta access token.'];
  $v=setting('meta_graph_version','v26.0');$j=http_json('https://graph.facebook.com/'.rawurlencode($v).'/'.rawurlencode($uid).'?fields=id,username&access_token='.urlencode($token));
  return ['ok'=>!empty($j['id']),'message'=>'Instagram API connection successful for '.($j['username']??$j['id']).'. Hashtag collection additionally requires the relevant approved access.'];
 }
 private static function facebook():array{
  $token=secret_setting('facebook_access_token')?:secret_setting('meta_access_token');if(!$token)return ['ok'=>false,'message'=>'Add a Facebook/Meta access token first.'];
  $ids=self::pageIds();$v=setting('meta_graph_version','v26.0');
  if($ids){$j=http_json('https://graph.facebook.com/'.rawurlencode($v).'/'.rawurlencode($ids[0]).'?fields=id,name&access_token='.urlencode($token));return ['ok'=>!empty($j['id']),'message'=>'Facebook Pages API connection successful for '.($j['name']??$j['id']).'.'];}
  $j=http_json('https://graph.facebook.com/'.rawurlencode($v).'/me/accounts?fields=id,name&limit=5&access_token='.urlencode($token));
  return ['ok'=>isset($j['data']),'message'=>'Meta token works. Add Page IDs/usernames to monitor in Facebook settings.'];
 }
 private static function reddit():array{
  [$token,$ua]=self::redditToken();
  $j=http_json('https://oauth.reddit.com/search?q='.urlencode('environment').'&sort=new&limit=1&type=link',['Authorization: Bearer '.$token,'User-Agent: '.$ua]);
  return ['ok'=>isset($j['data']['children']),'message'=>'Reddit Data API connection successful. Use only within your approved Data API rights.'];
 }
 private static function news():array{$j=http_json('https://api.gdeltproject.org/api/v2/doc/doc?query=environment&mode=artlist&maxrecords=1&format=json');return ['ok'=>isset($j['articles']),'message'=>'GDELT News/Web connection successful.'];}
 private static function rss():array{
  $feeds=preg_split('/\r?\n/',trim(setting('rss_feeds')),-1,PREG_SPLIT_NO_EMPTY);if(!$feeds)return ['ok'=>false,'message'=>'Add at least one RSS/Atom feed URL.'];
  $raw=http_text(trim($feeds[0]),[],10);return ['ok'=>strlen($raw)>20,'message'=>'RSS feed connection successful.'];
 }
 public static function redditToken():array{
  $id=trim(setting('reddit_client_id'));$secret=secret_setting('reddit_client_secret');$ua=trim(setting('reddit_user_agent','TrendScopeAI/2.0 by approved-api-user'));
  if(!$id||!$secret)throw new Exception('Add your approved Reddit Data API Client ID and Client Secret.');
  $j=http_post_form_json('https://www.reddit.com/api/v1/access_token',['grant_type'=>'client_credentials'],['Authorization: Basic '.base64_encode($id.':'.$secret),'User-Agent: '.$ua]);
  if(empty($j['access_token']))throw new Exception('Reddit did not return an OAuth access token.');return [$j['access_token'],$ua];
 }
 public static function pageIds():array{
  $raw=trim(setting('facebook_page_ids'));if($raw==='')return [];$a=preg_split('/[\r\n,]+/',$raw,-1,PREG_SPLIT_NO_EMPTY);return array_values(array_unique(array_filter(array_map('trim',$a))));
 }
}
