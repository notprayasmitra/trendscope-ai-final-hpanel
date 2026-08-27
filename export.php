<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/analytics.php';
$sid=query_search_id();if(!$sid)die('Missing search_id');$rows=Analytics::topPosts($sid,100000);
header('Content-Type:text/csv; charset=UTF-8');header('Content-Disposition:attachment; filename="trendscope-search-'.$sid.'.csv"');
echo "\xEF\xBB\xBF";$o=fopen('php://output','w');
$heads=['platform','post_id','username','published_at','text','url','language','location','location_source','sentiment','sentiment_score','sentiment_confidence','likes','comments','shares','reposts','quotes','views','weighted_engagement'];
fputcsv($o,$heads);
foreach($rows as $p)fputcsv($o,[$p['platform'],$p['platform_post_id'],$p['username'],$p['published_at'],$p['text'],$p['post_url'],$p['language'],$p['location_name'],$p['location_source'],$p['sentiment_label'],$p['sentiment_score'],$p['sentiment_confidence'],$p['likes'],$p['comments'],$p['shares'],$p['reposts'],$p['quotes'],$p['views'],$p['weighted_engagement']]);
fclose($o);
