<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';
$sid=query_search_id();page_header('Reports');search_selector($sid);
?>
<div class="grid three" style="margin-top:15px">
 <div class="card"><h2>CSV dataset</h2><p class="muted">Post-level data with engagement, sentiment and location provenance.</p><a class="btn primary" href="export.php?type=posts&search_id=<?=$sid?>">Download CSV</a></div>
 <div class="card"><h2>Printable report</h2><p class="muted">Open a clean report and use browser Print → Save as PDF.</p><a class="btn primary" target="_blank" href="print_report.php?search_id=<?=$sid?>">Open report</a></div>
 <div class="card"><h2>Research metadata</h2><p class="muted">Includes query, dates, selected sources and data limitations.</p><a class="btn" target="_blank" href="print_report.php?search_id=<?=$sid?>#method">View methodology</a></div>
</div>
<?php page_footer();?>
