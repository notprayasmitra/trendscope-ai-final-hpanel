<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/sentiment.php';require_once __DIR__.'/includes/location.php';
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'&&!empty($_FILES['csv']['tmp_name'])){
 try{
  verify_csrf();$sid=(int)$_POST['search_id'];$f=fopen($_FILES['csv']['tmp_name'],'r');$hdr=fgetcsv($f);$map=array_flip(array_map('trim',$hdr));$se=new SentimentEngine();$le=new LocationEngine();$n=0;
  while(($r=fgetcsv($f))!==false){
   $g=function($k,$d='')use($map,$r){return isset($map[$k])?($r[$map[$k]]??$d):$d;};
   $platform=$g('platform','import');$pid=$g('post_id',sha1(implode('|',$r)));$username=$g('username','unknown');
   $aidrow=DB::one('SELECT id FROM trendscope_accounts WHERE platform=? AND platform_account_id=?',[$platform,$platform.'-'.$username]);
   if($aidrow)$aid=$aidrow['id'];else{DB::exec('INSERT INTO trendscope_accounts(platform,platform_account_id,username,display_name,followers,profile_location) VALUES(?,?,?,?,?,?)',[$platform,$platform.'-'.$username,$username,$g('display_name',$username),(int)$g('followers',0),$g('profile_location','')]);$aid=DB::lastId();}
   $text=$g('text','');$s=$se->analyze($text);$loc=$le->infer($g('location','').' '.$text);
   $ex=DB::one('SELECT id FROM trendscope_posts WHERE platform=? AND platform_post_id=?',[$platform,$pid]);
   if($ex)$postid=(int)$ex['id'];else{
    DB::exec('INSERT INTO trendscope_posts(platform,platform_post_id,account_id,text,post_url,published_at,language,location_name,location_region,location_country,latitude,longitude,location_source,location_confidence,sentiment_label,sentiment_score,sentiment_confidence,hashtags) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[
     $platform,$pid,$aid,$text,$g('url',''),$g('published_at',date('c')),$g('language',''),$g('location',$loc['name']??''),$loc['region']??'',$loc['country']??'',$loc['lat']??null,$loc['lng']??null,$g('location')?'imported':'ai_inferred',$g('location')?1:($loc['confidence']??null),$s['label'],$s['score'],$s['confidence'],'[]'
    ]);$postid=DB::lastId();
   }
   DB::insertIgnoreSearchPost($sid,$postid);
   DB::exec('INSERT INTO trendscope_engagement(post_id,likes,comments,shares,reposts,quotes,views,score) VALUES(?,?,?,?,?,?,?,?)',[$postid,(int)$g('likes',0),(int)$g('comments',0),(int)$g('shares',0),(int)$g('reposts',0),(int)$g('quotes',0),(int)$g('views',0),(int)$g('score',0)]);
   $n++;
  }
  fclose($f);$msg="$n rows imported.";
 }catch(Throwable $e){$msg='Error: '.$e->getMessage();}
}
page_header('CSV Import');$searches=DB::all('SELECT id,keyword FROM trendscope_searches ORDER BY id DESC');if($msg)echo '<div class="alert">'.h($msg).'</div>';
?>
<div class="card"><h2>Import platform/exported data</h2><p class="muted">Use this for Instagram, Facebook, Reddit or any licensed dataset when direct API access is unavailable.</p>
<form method="post" enctype="multipart/form-data"><?=csrf_field()?><div class="form-grid">
<div class="field"><label>Attach to analysis</label><select name="search_id" required><?php foreach($searches as $s):?><option value="<?=$s['id']?>">#<?=$s['id']?> · <?=h($s['keyword'])?></option><?php endforeach;?></select></div>
<div class="field"><label>CSV file</label><input type="file" name="csv" accept=".csv" required></div>
</div><div class="actions"><button class="btn primary">Import CSV</button><a class="btn" href="sample_import.csv">Sample format</a></div></form>
<div class="install-note" style="margin-top:18px"><b>Headers:</b> platform, post_id, username, display_name, followers, profile_location, text, url, published_at, language, location, likes, comments, shares, reposts, quotes, views, score.</div>
</div>
<?php page_footer();?>
