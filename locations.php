<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/analytics.php';
$sid=query_search_id();page_header('Geographic Intelligence');search_selector($sid);$rows=$sid?Analytics::locations($sid):[];
?>
<div class="grid two" style="margin-top:15px">
<div class="card"><h2>Location map</h2><div id="map" class="map"></div><p class="muted">Pins include platform-provided, publisher-country, imported and text-inferred locations where available. Review location provenance before research use.</p></div>
<div class="card"><h2>Top observed locations</h2><div class="table-wrap"><table><thead><tr><th>Location</th><th>Region</th><th>Country</th><th>Mentions</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><b><?=h($r['location'])?></b></td><td><?=h($r['location_region'])?></td><td><?=h($r['location_country'])?></td><td><?=fmt_num($r['mentions'])?></td></tr><?php endforeach;?>
</tbody></table></div></div></div>
<script>
const map=L.map('map').setView([22.8,79.1],4);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap'}).addTo(map);
<?php foreach($rows as $r)if($r['lat']&&$r['lng']):?>L.circleMarker([<?=$r['lat']?>,<?=$r['lng']?>],{radius:Math.min(20,5+<?=intval($r['mentions'])?>)}).addTo(map).bindPopup(<?=json_encode($r['location'].' · '.$r['mentions'].' mentions')?>);<?php endif;?>
</script>
<?php page_footer();?>
