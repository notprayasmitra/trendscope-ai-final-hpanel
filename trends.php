<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/analytics.php';
$sid=query_search_id();page_header('Trend & Time Analysis');search_selector($sid);$time=$sid?Analytics::timeline($sid):[];$max=['day'=>'—','mentions'=>0];
foreach($time as $r)if($r['mentions']>$max['mentions'])$max=$r;$first=$time[0]['day']??'—';$last=$time?end($time)['day']:'—';
?>
<div class="grid kpis">
<div class="card kpi"><small>First observed date</small><b style="font-size:20px"><?=h($first)?></b></div>
<div class="card kpi"><small>Latest observed date</small><b style="font-size:20px"><?=h($last)?></b></div>
<div class="card kpi"><small>Peak date</small><b style="font-size:20px"><?=h($max['day'])?></b></div>
<div class="card kpi"><small>Peak mentions</small><b><?=fmt_num($max['mentions'])?></b></div>
</div>
<div class="card"><h2>Keyword mentions over time</h2><div class="chartbox"><canvas id="trend"></canvas></div></div>
<script>tsChart('trend','line',<?=json_encode(array_column($time,'day'))?>,<?=json_encode(array_map('intval',array_column($time,'mentions')))?>,'Mentions')</script>
<?php page_footer();?>
