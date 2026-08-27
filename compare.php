<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';require_once __DIR__.'/includes/analytics.php';
page_header('Compare Analyses');$searches=DB::all('SELECT id,keyword,start_date,end_date FROM trendscope_searches ORDER BY id DESC LIMIT 30');$ids=array_map('intval',$_GET['ids']??[]);
?>
<div class="card"><form method="get"><h2>Select up to 4 analyses</h2><div class="checks">
<?php foreach($searches as $s):?><label class="check"><input type="checkbox" name="ids[]" value="<?=$s['id']?>" <?=in_array($s['id'],$ids)?'checked':''?>> <?=h($s['keyword'])?> <small>#<?=$s['id']?></small></label><?php endforeach;?>
</div><div class="actions"><button class="btn primary">Compare</button></div></form></div>
<?php if($ids):?><div class="card" style="margin-top:18px"><h2>Comparison</h2><div class="table-wrap"><table><thead><tr><th>Keyword</th><th>Mentions</th><th>Accounts</th><th>Engagement</th><th>Views</th><th>Positive</th><th>Negative</th></tr></thead><tbody>
<?php foreach(array_slice($ids,0,4) as $id){$s=DB::one('SELECT keyword FROM trendscope_searches WHERE id=?',[$id]);$m=Analytics::summary($id);$sent=Analytics::sentiments($id);$d=[];$t=0;foreach($sent as $x){$d[$x['label']]=$x['value'];$t+=$x['value'];}$eng=$m['likes']+$m['comments']+$m['shares']+$m['reposts']+$m['quotes'];?>
<tr><td><b><?=h($s['keyword']??'')?></b></td><td><?=fmt_num($m['mentions'])?></td><td><?=fmt_num($m['accounts'])?></td><td><?=fmt_num($eng)?></td><td><?=fmt_num($m['views'])?></td><td><?=round(($d['positive']??0)/max(1,$t)*100,1)?>%</td><td><?=round(($d['negative']??0)/max(1,$t)*100,1)?>%</td></tr>
<?php }?>
</tbody></table></div></div><?php endif;page_footer();?>
