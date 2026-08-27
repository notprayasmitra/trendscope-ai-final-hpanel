<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/analytics.php';
$sid=query_search_id();page_header('Account Intelligence');search_selector($sid);$rows=$sid?Analytics::topAccounts($sid):[];
?>
<div class="card" style="margin-top:15px">
<h2>Most active & influential observed accounts</h2>
<div class="table-wrap"><table><thead><tr><th>Platform</th><th>Account</th><th>Followers</th><th>Profile location</th><th>Keyword posts</th><th>Total engagement</th><th>Avg/Post</th></tr></thead><tbody>
<?php foreach($rows as $a):?><tr><td><?=platform_badge($a['platform'])?></td><td><b>@<?=h($a['username'])?></b><br><span class="muted"><?=h($a['display_name'])?></span></td><td><?=fmt_num($a['followers'])?></td><td><?=h($a['profile_location'])?></td><td><?=fmt_num($a['posts'])?></td><td><?=fmt_num($a['engagement'])?></td><td><?=fmt_num($a['posts']?($a['engagement']/$a['posts']):0)?></td></tr><?php endforeach;?>
</tbody></table></div></div>
<?php page_footer();?>
