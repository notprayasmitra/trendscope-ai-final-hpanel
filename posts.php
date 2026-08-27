<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/analytics.php';
$sid=query_search_id();page_header('Posts & Engagement');search_selector($sid);
if(!$sid){echo '<div class="card empty">Select an analysis.</div>';page_footer();exit;}
$posts=Analytics::topPosts($sid,200);
?>
<div class="card" style="margin-top:15px">
 <div class="headrow"><h2>Posts ranked by weighted engagement</h2><a class="btn small" href="export.php?type=posts&search_id=<?=$sid?>">Export CSV</a></div>
 <div class="table-wrap"><table><thead><tr><th>Published</th><th>Platform</th><th>Account</th><th>Post</th><th>Sentiment</th><th>Likes</th><th>Comments</th><th>Shares</th><th>Reposts</th><th>Quotes</th><th>Views</th><th>Score</th></tr></thead><tbody>
 <?php foreach($posts as $p):?><tr>
  <td><?=h(substr($p['published_at'],0,16))?></td><td><?=platform_badge($p['platform'])?></td><td>@<?=h($p['username'])?></td>
  <td class="post-text"><?php if($p['post_url']&&$p['post_url']!=='#'):?><a href="<?=h($p['post_url'])?>" target="_blank"><?=h(mb_strimwidth($p['text'],0,180,'…'))?></a><?php else:?><?=h(mb_strimwidth($p['text'],0,180,'…'))?><?php endif;?></td>
  <td><?=sentiment_badge($p['sentiment_label'])?></td><td><?=fmt_num($p['likes'])?></td><td><?=fmt_num($p['comments'])?></td><td><?=fmt_num($p['shares'])?></td><td><?=fmt_num($p['reposts'])?></td><td><?=fmt_num($p['quotes'])?></td><td><?=fmt_num($p['views'])?></td><td><b><?=fmt_num($p['weighted_engagement'])?></b></td>
 </tr><?php endforeach;?>
 </tbody></table></div>
</div>
<?php page_footer();?>
