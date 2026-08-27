<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/topics.php';require_once __DIR__.'/includes/analytics.php';
$sid=query_search_id();page_header('Topics & Hashtags');search_selector($sid);$s=$sid?DB::one('SELECT keyword FROM trendscope_searches WHERE id=?',[$sid]):null;$topics=$sid?(new TopicEngine())->extract($sid,$s['keyword']??''):[];$tags=$sid?Analytics::hashtags($sid):[];
?>
<div class="grid two" style="margin-top:15px">
 <div class="card"><h2>Related terms</h2><p class="muted">High-frequency terms extracted from the collected text after basic stop-word filtering.</p><div class="pillrow"><?php foreach($topics as $t=>$n):?><span class="pill"><?=h($t)?> · <?=$n?></span><?php endforeach;?></div></div>
 <div class="card"><h2>Top hashtags</h2><div class="pillrow"><?php foreach($tags as $t=>$n):?><span class="pill"><?=h($t)?> · <?=$n?></span><?php endforeach;?></div></div>
</div>
<div class="card" style="margin-top:18px"><h2>Related-term frequency</h2><div class="chartbox"><canvas id="terms"></canvas></div></div>
<script>tsChart('terms','bar',<?=json_encode(array_keys(array_slice($topics,0,15,true)),JSON_UNESCAPED_UNICODE)?>,<?=json_encode(array_values(array_slice($topics,0,15,true)))?>,'Frequency')</script>
<?php page_footer();?>
