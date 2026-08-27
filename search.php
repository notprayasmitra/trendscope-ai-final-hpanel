<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/collector.php';require_once __DIR__.'/includes/alerts.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  verify_csrf();$keyword=trim($_POST['keyword']??'');if(!$keyword)throw new Exception('Enter a keyword.');
  $platforms=$_POST['platforms']??[];if(!$platforms)throw new Exception('Select at least one source.');
  DB::exec('INSERT INTO trendscope_searches(keyword,platforms,start_date,end_date,location_filter,language_filter,monitor_enabled,status,created_by) VALUES(?,?,?,?,?,?,?,?,?)',[
   $keyword,json_encode(array_values($platforms)),$_POST['start_date'],$_POST['end_date'],trim($_POST['location_filter']??''),$_POST['language_filter']??'all',isset($_POST['monitor_enabled'])?1:0,'collecting',auth_user()['id']
  ]);
  $sid=DB::lastId();$s=DB::one('SELECT * FROM trendscope_searches WHERE id=?',[$sid]);$result=(new Collector())->collect($sid,$s);
  DB::exec('UPDATE trendscope_searches SET status=? WHERE id=?',['complete',$sid]);AlertEngine::refresh($sid);$_SESSION['collection_result']=$result;header('Location:index.php?search_id='.$sid);exit;
 }catch(Throwable $e){flash('error',$e->getMessage());}
}
page_header('New Keyword Analysis');?>
<div class="card">
 <h2>Search and analyze</h2>
 <p class="muted">Choose public/authorized sources. Live X and YouTube collection requires API credentials in Settings. News uses GDELT. Demo creates sample records to test the portal immediately.</p>
 <form method="post"><?=csrf_field()?>
  <div class="form-grid">
   <div class="field"><label>Keyword or phrase</label><input name="keyword" placeholder="e.g. E-Waste" required></div>
   <div class="field"><label>Location filter</label><input name="location_filter" placeholder="India / Himachal Pradesh / Delhi"></div>
   <div class="field"><label>Start date</label><input type="date" name="start_date" value="<?=date('Y-m-d',strtotime('-7 days'))?>" required></div>
   <div class="field"><label>End date</label><input type="date" name="end_date" value="<?=date('Y-m-d')?>" required></div>
   <div class="field"><label>Language</label><select name="language_filter"><option value="all">All languages</option><option value="English">English</option><option value="Hindi">Hindi</option><option value="Hinglish">Hinglish</option></select></div>
  </div>
  <h2 style="margin-top:24px">Sources</h2>
  <div class="checks">
   <label class="check"><input type="checkbox" name="platforms[]" value="x"> X</label>
   <label class="check"><input type="checkbox" name="platforms[]" value="youtube"> YouTube</label>
   <label class="check"><input type="checkbox" name="platforms[]" value="news" checked> News / Web (GDELT)</label><label class="check"><input type="checkbox" name="platforms[]" value="rss"> Custom RSS sites</label>
   <label class="check"><input type="checkbox" name="platforms[]" value="instagram"> Instagram <small>(approved Meta hashtag access)</small></label>
   <label class="check"><input type="checkbox" name="platforms[]" value="facebook"> Facebook <small>(configured approved Pages)</small></label>
   <label class="check"><input type="checkbox" name="platforms[]" value="reddit"> Reddit <small>(approved Data API)</small></label>
   <label class="check"><input type="checkbox" name="platforms[]" value="demo"> Demo dataset</label>
  </div>
  <div class="checks" style="margin-top:14px"><label class="check"><input type="checkbox" name="monitor_enabled" value="1"> Save for scheduled monitoring</label></div>
  <div class="actions"><button class="btn primary">Search & Analyze</button><a class="btn" href="settings.php">Configure APIs</a></div>
 </form>
</div>
<?php page_footer();?>
