<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/analytics.php';
$sid=query_search_id();if(!$sid){$last=DB::one('SELECT id FROM trendscope_searches ORDER BY id DESC LIMIT 1');$sid=(int)($last['id']??0);}
page_header('Intelligence Overview');
if(!$sid){?><div class="card empty"><h2>No analysis yet</h2><p>Create your first keyword analysis to populate the dashboard.</p><a class="btn primary" href="search.php">New Analysis</a></div><?php page_footer();exit;}
$s=DB::one('SELECT * FROM trendscope_searches WHERE id=?',[$sid]);$sum=Analytics::summary($sid);$plats=Analytics::platforms($sid);$sent=Analytics::sentiments($sid);$time=Analytics::timeline($sid);$loc=Analytics::locations($sid);$acc=Analytics::topAccounts($sid);$posts=Analytics::topPosts($sid,6);$tags=Analytics::hashtags($sid);
$eng=($sum['likes']??0)+($sum['comments']??0)+($sum['shares']??0)+($sum['reposts']??0)+($sum['quotes']??0);
?>
<div class="headrow"><div><h2 style="margin:0"><?=h($s['keyword'])?></h2><span class="muted"><?=h($s['start_date'])?> → <?=h($s['end_date'])?> · <?=h($s['location_filter']?:'All locations')?></span></div><?php search_selector($sid)?></div>
<?php if(!empty($_SESSION['collection_result'])):?><div class="alert"><b>Collection result:</b><br><?php foreach($_SESSION['collection_result'] as $p=>$r)echo h(strtoupper($p)).': '.h($r['count']??0).' records · '.h($r['status']??'').' '.h($r['message']??'').'<br>';unset($_SESSION['collection_result']);?></div><?php endif;?>
<div class="grid kpis">
 <div class="card kpi"><small>Total Mentions</small><b><?=fmt_num($sum['mentions']??0)?></b><em>Observed records</em></div>
 <div class="card kpi"><small>Unique Accounts</small><b><?=fmt_num($sum['accounts']??0)?></b><em>Across selected sources</em></div>
 <div class="card kpi"><small>Total Engagement</small><b><?=fmt_num($eng)?></b><em>Likes + comments + shares + reposts + quotes</em></div>
 <div class="card kpi"><small>Views / Impressions</small><b><?=fmt_num($sum['views']??0)?></b><em>Where source exposes metric</em></div>
</div>
<div class="grid two">
 <div class="card"><h2>Mentions over time</h2><div class="chartbox"><canvas id="timeline"></canvas></div></div>
 <div class="card"><h2>Sentiment distribution</h2><div class="chartbox"><canvas id="sentiment"></canvas></div></div>
</div>
<div class="grid two" style="margin-top:18px">
 <div class="card"><h2>Platform distribution</h2><div class="chartbox"><canvas id="platform"></canvas></div></div>
 <div class="card ai-box"><h2>Automated insight</h2><?php $pos=$neg=$neu=0;foreach($sent as $r){if($r['label']==='positive')$pos=$r['value'];elseif($r['label']==='negative')$neg=$r['value'];else$neu=$r['value'];}$total=max(1,$pos+$neg+$neu);$topP=$plats[0]['platform']??'N/A';$topL=$loc[0]['location']??'Unknown';?>
  <p>For <b><?=h($s['keyword'])?></b>, this dataset contains <b><?=fmt_num($sum['mentions'])?></b> mentions from <b><?=fmt_num($sum['accounts'])?></b> unique accounts/sources. <b><?=h(strtoupper($topP))?></b> contributes the largest observed volume. Positive sentiment is <b><?=round($pos/$total*100,1)?>%</b>, negative sentiment <b><?=round($neg/$total*100,1)?>%</b>. The most frequently observed/inferred location is <b><?=h($topL)?></b>.</p>
  <p class="muted">Sentiment and inferred locations are model-derived; engagement fields are source-provided where available.</p>
 </div>
</div>
<div class="grid two" style="margin-top:18px">
 <div class="card"><div class="headrow"><h2>Top engaging posts</h2><a class="btn small" href="posts.php?search_id=<?=$sid?>">View all</a></div><div class="table-wrap"><table><thead><tr><th>Source</th><th>Account</th><th>Post</th><th>Weighted engagement</th></tr></thead><tbody><?php foreach($posts as $p):?><tr><td><?=platform_badge($p['platform'])?></td><td>@<?=h($p['username'])?></td><td class="post-text"><?=h(mb_strimwidth($p['text'],0,120,'…'))?></td><td><b><?=fmt_num($p['weighted_engagement'])?></b></td></tr><?php endforeach;?></tbody></table></div></div>
 <div class="card"><h2>Top accounts</h2><div class="table-wrap"><table><thead><tr><th>Account</th><th>Posts</th><th>Engagement</th></tr></thead><tbody><?php foreach($acc as $a):?><tr><td><?=platform_badge($a['platform'])?> @<?=h($a['username'])?></td><td><?=fmt_num($a['posts'])?></td><td><?=fmt_num($a['engagement'])?></td></tr><?php endforeach;?></tbody></table></div><h2 style="margin-top:20px">Top hashtags</h2><div class="pillrow"><?php foreach($tags as $tag=>$n):?><span class="pill"><?=h($tag)?> · <?=$n?></span><?php endforeach;?></div></div>
</div>
<script>
tsChart('timeline','line',<?=json_encode(array_column($time,'day'))?>,<?=json_encode(array_map('intval',array_column($time,'mentions')))?>,'Mentions');
tsChart('sentiment','doughnut',<?=json_encode(array_column($sent,'label'))?>,<?=json_encode(array_map('intval',array_column($sent,'value')))?>,'Posts');
tsChart('platform','bar',<?=json_encode(array_column($plats,'platform'))?>,<?=json_encode(array_map('intval',array_column($plats,'mentions')))?>,'Mentions');
</script>
<?php page_footer();?>
