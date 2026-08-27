<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/analytics.php';
$sid=query_search_id();page_header('Sentiment Analysis');search_selector($sid);$sent=$sid?Analytics::sentiments($sid):[];$posts=$sid?Analytics::topPosts($sid,100):[];$by=[];
foreach($posts as $p){$l=$p['sentiment_label'];$by[$l]['posts']=($by[$l]['posts']??0)+1;$by[$l]['eng']=($by[$l]['eng']??0)+$p['weighted_engagement'];}
?>
<div class="grid two" style="margin-top:15px">
<div class="card"><h2>Sentiment distribution</h2><div class="chartbox"><canvas id="sent"></canvas></div></div>
<div class="card"><h2>Sentiment × engagement</h2><div class="table-wrap"><table><thead><tr><th>Sentiment</th><th>Posts</th><th>Weighted Engagement</th></tr></thead><tbody>
<?php foreach($by as $k=>$v):?><tr><td><?=sentiment_badge($k)?></td><td><?=$v['posts']?></td><td><?=fmt_num($v['eng'])?></td></tr><?php endforeach;?>
</tbody></table></div><p class="muted">Sentiment is AI-inferred using the built-in multilingual lexicon. You can replace it later with a larger NLP model.</p></div></div>
<div class="card" style="margin-top:18px"><h2>Post-level sentiment</h2><div class="table-wrap"><table><thead><tr><th>Post</th><th>Sentiment</th><th>Score</th><th>Confidence</th></tr></thead><tbody>
<?php foreach($posts as $p):?><tr><td class="post-text"><?=h(mb_strimwidth($p['text'],0,180,'…'))?></td><td><?=sentiment_badge($p['sentiment_label'])?></td><td><?=h($p['sentiment_score'])?></td><td><?=round(($p['sentiment_confidence']??0)*100,1)?>%</td></tr><?php endforeach;?>
</tbody></table></div></div>
<script>tsChart('sent','doughnut',<?=json_encode(array_column($sent,'label'))?>,<?=json_encode(array_map('intval',array_column($sent,'value')))?>,'Posts')</script>
<?php page_footer();?>
