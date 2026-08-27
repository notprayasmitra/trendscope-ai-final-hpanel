<?php
function page_header($title='Dashboard'){
 $u=auth_user();$sid=query_search_id();
 $nav=[['index.php','Overview','◫'],['search.php','New Search','⌕'],['posts.php','Posts & Engagement','↗'],['accounts.php','Accounts','◎'],['sentiment.php','Sentiment','◒'],['locations.php','Locations','⌖'],['trends.php','Trends','⌁'],['topics.php','Topics & Hashtags','#'],['insights.php','AI Insights','✦'],['alerts.php','Alerts','!'],['compare.php','Compare','⇄'],['import.php','Import CSV','⇧'],['reports.php','Reports','▤'],['settings.php','Settings','⚙']];
 echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($title).' · '.h(setting('app_name','TrendScope AI')).'</title><link rel="stylesheet" href="assets/style.css"><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script></head><body><div class="app">';
 echo '<aside class="sidebar"><div class="brand"><div class="logo">T</div><div><strong>'.h(setting('app_name','TrendScope AI')).'</strong><small>Digital Intelligence</small></div></div><nav>';
 foreach($nav as $n){$q=$sid?'?search_id='.$sid:'';echo '<a href="'.$n[0].$q.'"><span>'.$n[2].'</span>'.$n[1].'</a>';}
 echo '</nav><div class="sidebar-foot"><small>Signed in as</small><b>'.h($u['name']??'Admin').'</b><a href="logout.php">Log out</a></div></aside>';
 echo '<main><header class="topbar"><div><h1>'.h($title).'</h1><p>'.date('l, d M Y · h:i A').'</p></div><a class="btn primary" href="search.php">+ New analysis</a></header><section class="content">';
 if(!empty($_SESSION['flash'])){foreach($_SESSION['flash'] as $f)echo '<div class="alert '.h($f['type']).'">'.h($f['msg']).'</div>';unset($_SESSION['flash']);}
}
function page_footer(){echo '</section><footer>TrendScope AI · Observed, calculated and AI-inferred data are labelled separately.</footer></main></div><script src="assets/app.js"></script></body></html>';}
function search_selector($sid){$s=DB::all('SELECT id,keyword,created_at FROM trendscope_searches ORDER BY id DESC LIMIT 30');if(!$s)return;echo '<form class="search-switch" method="get"><label>Analysis</label><select name="search_id" onchange="this.form.submit()">';foreach($s as $x)echo '<option value="'.$x['id'].'" '.($sid==$x['id']?'selected':'').'>#'.$x['id'].' · '.h($x['keyword']).'</option>';echo '</select></form>';}
