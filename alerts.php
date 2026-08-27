<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/alerts.php';
$sid=query_search_id();page_header('Alerts & Anomalies');search_selector($sid);
if($sid){AlertEngine::refresh($sid);$rows=DB::all('SELECT * FROM trendscope_alerts WHERE search_id=? ORDER BY id DESC',[$sid]);}else$rows=[];
?>
<div class="card" style="margin-top:15px"><h2>Rule-based monitoring alerts</h2><p class="muted">Current rules flag high negative sentiment, high weighted engagement and simple volume spikes.</p>
<?php if(!$rows):?><div class="empty">No alert condition is currently triggered.</div><?php else:?><div class="table-wrap"><table><thead><tr><th>Severity</th><th>Type</th><th>Alert</th><th>Created</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><span class="badge"><?=h(strtoupper($r['severity']))?></span></td><td><?=h($r['alert_type'])?></td><td><?=h($r['message'])?></td><td><?=h($r['created_at'])?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?>
</div>
<?php page_footer();?>
