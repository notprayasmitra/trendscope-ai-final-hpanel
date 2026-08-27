<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/analytics.php';
$sid=query_search_id();$s=DB::one('SELECT * FROM trendscope_searches WHERE id=?',[$sid]);$sum=Analytics::summary($sid);$plats=Analytics::platforms($sid);$sent=Analytics::sentiments($sid);$acc=Analytics::topAccounts($sid);$posts=Analytics::topPosts($sid,10);
?><!doctype html><html><head><meta charset="utf-8"><title>TrendScope Report</title><style>
body{font-family:Arial,sans-serif;color:#172033;max-width:1000px;margin:35px auto;padding:0 20px}h1{margin-bottom:4px}h2{margin-top:30px;border-bottom:1px solid #ddd;padding-bottom:8px}.muted{color:#68748a}.k{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}.k div{border:1px solid #ddd;border-radius:10px;padding:14px}.k b{font-size:24px;display:block}table{width:100%;border-collapse:collapse;font-size:12px}th,td{border:1px solid #ddd;padding:8px;text-align:left}@media print{button{display:none}body{margin:0}}
</style></head><body>
<button onclick="print()">Print / Save PDF</button>
<h1><?=h(setting('app_name','TrendScope AI'))?> — Intelligence Report</h1>
<p class="muted">Keyword: <b><?=h($s['keyword']??'')?></b> · <?=h($s['start_date']??'')?> to <?=h($s['end_date']??'')?> · Generated <?=date('d M Y H:i')?></p>
<div class="k"><div><span>Mentions</span><b><?=fmt_num($sum['mentions']??0)?></b></div><div><span>Accounts</span><b><?=fmt_num($sum['accounts']??0)?></b></div><div><span>Likes</span><b><?=fmt_num($sum['likes']??0)?></b></div><div><span>Views</span><b><?=fmt_num($sum['views']??0)?></b></div></div>
<h2>Platform summary</h2><table><tr><th>Platform</th><th>Mentions</th><th>Engagement</th></tr><?php foreach($plats as $r):?><tr><td><?=h($r['platform'])?></td><td><?=$r['mentions']?></td><td><?=$r['engagement']?></td></tr><?php endforeach;?></table>
<h2>Sentiment</h2><table><tr><th>Label</th><th>Posts</th></tr><?php foreach($sent as $r):?><tr><td><?=h($r['label'])?></td><td><?=$r['value']?></td></tr><?php endforeach;?></table>
<h2>Top accounts</h2><table><tr><th>Account</th><th>Platform</th><th>Posts</th><th>Engagement</th></tr><?php foreach($acc as $r):?><tr><td>@<?=h($r['username'])?></td><td><?=h($r['platform'])?></td><td><?=$r['posts']?></td><td><?=$r['engagement']?></td></tr><?php endforeach;?></table>
<h2>Top posts</h2><table><tr><th>Platform</th><th>Account</th><th>Post</th><th>Sentiment</th><th>Engagement</th></tr><?php foreach($posts as $p):?><tr><td><?=h($p['platform'])?></td><td>@<?=h($p['username'])?></td><td><?=h(mb_strimwidth($p['text'],0,220,'…'))?></td><td><?=h($p['sentiment_label'])?></td><td><?=$p['weighted_engagement']?></td></tr><?php endforeach;?></table>
<h2 id="method">Methodology & limitations</h2>
<p>The report combines source-provided public metadata with calculated analytics and AI-inferred fields. Engagement is based on metrics available from the source at collection time. Weighted engagement = likes + 2×comments + 3×(shares/reposts) + 3×quotes. Sentiment uses the built-in multilingual lexicon unless replaced by a configured external model. AI-inferred locations are not equivalent to GPS or platform-verified locations and must be interpreted with their provenance/confidence. Missing platform metrics are not estimated.</p>
<p>Selected sources: <?=h(implode(', ',json_decode($s['platforms']??'[]',true)?:[]))?>. Data availability is constrained by API access, source policies, quotas and the requested time window.</p>
</body></html>
