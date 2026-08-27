<?php
require __DIR__.'/includes/bootstrap.php';require_auth();require_once __DIR__.'/includes/layout.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  verify_csrf();$section=$_POST['section']??'general';
  if($section==='general'){
   set_setting('app_name',trim($_POST['app_name']??'TrendScope AI'));
   set_setting('rss_feeds',trim($_POST['rss_feeds']??''));
  }
  if($section==='youtube' && trim($_POST['youtube_api_key']??'')!=='')set_secret_setting('youtube_api_key',trim($_POST['youtube_api_key']));
  if($section==='x' && trim($_POST['x_bearer_token']??'')!=='')set_secret_setting('x_bearer_token',trim($_POST['x_bearer_token']));
  if($section==='meta'){
   set_setting('meta_graph_version',trim($_POST['meta_graph_version']??'v26.0'));
   set_setting('meta_app_id',trim($_POST['meta_app_id']??''));
   set_setting('instagram_ig_user_id',trim($_POST['instagram_ig_user_id']??''));
   set_setting('facebook_page_ids',trim($_POST['facebook_page_ids']??''));
   foreach(['meta_app_secret','meta_access_token','instagram_access_token','facebook_access_token'] as $k)if(trim($_POST[$k]??'')!=='')set_secret_setting($k,trim($_POST[$k]));
  }
  if($section==='reddit'){
   set_setting('reddit_client_id',trim($_POST['reddit_client_id']??''));set_setting('reddit_user_agent',trim($_POST['reddit_user_agent']??''));
   if(trim($_POST['reddit_client_secret']??'')!=='')set_secret_setting('reddit_client_secret',trim($_POST['reddit_client_secret']));
  }
  if(!empty($_POST['clear_secret']))foreach((array)$_POST['clear_secret'] as $k)if(in_array($k,['youtube_api_key','x_bearer_token','meta_app_secret','meta_access_token','instagram_access_token','facebook_access_token','reddit_client_secret'],true))set_secret_setting($k,'');
  flash('success','Connector settings saved.');header('Location:settings.php#'.urlencode($section));exit;
 }catch(Throwable $e){flash('error',$e->getMessage());}
}
function configured_label($key,$secret=false){$yes=$secret?secret_configured($key):trim(setting($key))!=='';return $yes?'<span class="conn-state good">Configured</span>':'<span class="conn-state pending">Not configured</span>';}
function test_button($name){return '<button class="btn small" type="submit" formaction="connector_test.php" formmethod="post" name="connector" value="'.h($name).'" formnovalidate>Test connection</button>';}
page_header('API Connectors & Settings');
?>
<div class="card connector-overview"><h2>Connector status</h2><p class="muted">Secrets are encrypted before being stored. Leave a secret field blank to keep the existing credential. Live availability is still controlled by each platform's approval, permissions, quotas and pricing. Save a new credential before pressing Test connection.</p>
<div class="connector-grid">
 <div class="connector-mini"><b>YouTube</b><?=configured_label('youtube_api_key',true)?><small>Search + video statistics</small></div>
 <div class="connector-mini"><b>X</b><?=configured_label('x_bearer_token',true)?><small>Recent public post search</small></div>
 <div class="connector-mini"><b>Instagram</b><?=configured_label('instagram_ig_user_id')?><small>Approved hashtag/public content</small></div>
 <div class="connector-mini"><b>Facebook</b><?=configured_label('facebook_page_ids')?><small>Configured public/managed Pages</small></div>
 <div class="connector-mini"><b>Reddit</b><?=configured_label('reddit_client_id')?><small>Approved Data API OAuth</small></div>
 <div class="connector-mini"><b>News / GDELT</b><span class="conn-state good">Built in</span><small>Public news/web index</small></div>
</div></div>

<div class="card" id="general"><h2>Portal & Web Sources</h2><form method="post"><?=csrf_field()?><input type="hidden" name="section" value="general">
<div class="field"><label>Portal name</label><input name="app_name" value="<?=h(setting('app_name','TrendScope AI'))?>"></div>
<div class="field"><label>Custom RSS / Atom feeds</label><textarea name="rss_feeds" rows="5" placeholder="https://example.org/feed.xml&#10;https://another.example/rss"><?=h(setting('rss_feeds'))?></textarea><small>One public feed URL per line.</small></div><div class="actions"><button class="btn primary">Save</button><?=test_button('rss')?><?=test_button('news')?></div></form></div>

<div class="grid two">
<div class="card" id="youtube"><h2>YouTube <?=configured_label('youtube_api_key',true)?></h2><form method="post"><?=csrf_field()?><input type="hidden" name="section" value="youtube">
<div class="field"><label>YouTube Data API key</label><input type="password" name="youtube_api_key" autocomplete="new-password" placeholder="<?=secret_configured('youtube_api_key')?'Stored securely — enter only to replace':'Paste API key'?>"><small>Enable YouTube Data API v3 in Google Cloud. Quota applies.</small></div>
<?php if(secret_configured('youtube_api_key')):?><label class="check"><input type="checkbox" name="clear_secret[]" value="youtube_api_key"> Clear stored key</label><?php endif;?><div class="actions"><button class="btn primary">Save YouTube</button><?=test_button('youtube')?></div></form></div>

<div class="card" id="x"><h2>X <?=configured_label('x_bearer_token',true)?></h2><form method="post"><?=csrf_field()?><input type="hidden" name="section" value="x">
<div class="field"><label>X API Bearer Token</label><input type="password" name="x_bearer_token" autocomplete="new-password" placeholder="<?=secret_configured('x_bearer_token')?'Stored securely — enter only to replace':'Paste Bearer Token'?>"><small>Uses X API v2 recent search. Your plan/credits determine accessible volume and fields.</small></div>
<?php if(secret_configured('x_bearer_token')):?><label class="check"><input type="checkbox" name="clear_secret[]" value="x_bearer_token"> Clear stored token</label><?php endif;?><div class="actions"><button class="btn primary">Save X</button><?=test_button('x')?></div></form></div>
</div>

<div class="card" id="meta"><h2>Meta: Instagram + Facebook</h2><p class="muted">One Meta app can support both connectors. Instagram collection uses approved hashtag/public-content access. Facebook searches posts only from Pages you configure and are authorized to read; this is not unrestricted search of every Facebook user.</p>
<form method="post"><?=csrf_field()?><input type="hidden" name="section" value="meta"><div class="form-grid">
<div class="field"><label>Graph API version</label><input name="meta_graph_version" value="<?=h(setting('meta_graph_version','v26.0'))?>"><small>Default is v26.0 (current at package build date).</small></div>
<div class="field"><label>Meta App ID</label><input name="meta_app_id" value="<?=h(setting('meta_app_id'))?>"></div>
<div class="field"><label>Meta App Secret</label><input type="password" name="meta_app_secret" autocomplete="new-password" placeholder="<?=secret_configured('meta_app_secret')?'Stored securely — enter only to replace':'Optional for these server reads'?>"></div>
<div class="field"><label>General Meta access token</label><input type="password" name="meta_access_token" autocomplete="new-password" placeholder="<?=secret_configured('meta_access_token')?'Stored securely — enter only to replace':'Approved access token'?>"></div>
<div class="field"><label>Instagram Professional Account ID</label><input name="instagram_ig_user_id" value="<?=h(setting('instagram_ig_user_id'))?>" placeholder="1784..."><small>Required by Instagram hashtag search.</small></div>
<div class="field"><label>Instagram access token</label><input type="password" name="instagram_access_token" autocomplete="new-password" placeholder="<?=secret_configured('instagram_access_token')?'Stored securely — enter only to replace':'Blank = use General Meta token'?>"></div>
<div class="field"><label>Facebook access token</label><input type="password" name="facebook_access_token" autocomplete="new-password" placeholder="<?=secret_configured('facebook_access_token')?'Stored securely — enter only to replace':'Blank = use General Meta token'?>"></div>
<div class="field"><label>Facebook Page IDs/usernames to monitor</label><textarea name="facebook_page_ids" rows="5" placeholder="1234567890&#10;YourPageUsername"><?=h(setting('facebook_page_ids'))?></textarea><small>One Page ID or username per line. The app/token must have permission to read it.</small></div>
</div>
<div class="checks"><?php foreach(['meta_app_secret','meta_access_token','instagram_access_token','facebook_access_token'] as $k)if(secret_configured($k))echo '<label class="check"><input type="checkbox" name="clear_secret[]" value="'.h($k).'"> Clear '.h(str_replace('_',' ',$k)).'</label>';?></div>
<div class="actions"><button class="btn primary">Save Meta settings</button><?=test_button('instagram')?><?=test_button('facebook')?></div></form>
<div class="install-note"><b>Approval requirement:</b> Instagram hashtag/public-content access and Facebook Page Public Content Access are controlled by Meta App Review. The connector will show a Meta API error if your token is valid but the requested feature has not been approved.</div></div>

<div class="card" id="reddit"><h2>Reddit Data API</h2><p class="muted">Use this only if Reddit has granted/registered Data API access for your use case. TrendScope uses OAuth; unauthenticated scraping is not used.</p><form method="post"><?=csrf_field()?><input type="hidden" name="section" value="reddit"><div class="form-grid">
<div class="field"><label>Client ID</label><input name="reddit_client_id" value="<?=h(setting('reddit_client_id'))?>"></div>
<div class="field"><label>Client Secret</label><input type="password" name="reddit_client_secret" autocomplete="new-password" placeholder="<?=secret_configured('reddit_client_secret')?'Stored securely — enter only to replace':'Approved client secret'?>"></div>
<div class="field"><label>User-Agent</label><input name="reddit_user_agent" value="<?=h(setting('reddit_user_agent','TrendScopeAI/2.0 by approved-api-user'))?>"><small>Use a descriptive User-Agent tied to your registered app.</small></div></div>
<?php if(secret_configured('reddit_client_secret')):?><label class="check"><input type="checkbox" name="clear_secret[]" value="reddit_client_secret"> Clear stored client secret</label><?php endif;?><div class="actions"><button class="btn primary">Save Reddit</button><?=test_button('reddit')?></div></form></div>
<?php page_footer();?>
