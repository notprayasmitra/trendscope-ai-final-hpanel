<?php
if(file_exists(__DIR__.'/config.php')){header('Location: login.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $driver=$_POST['driver']??'mysql';
  $config=['app_name'=>trim($_POST['app_name']?:'TrendScope AI'),'db_driver'=>$driver,'sqlite_path'=>__DIR__.'/storage/trendscope.sqlite','mysql'=>['host'=>$_POST['db_host']??'localhost','port'=>(int)($_POST['db_port']??3306),'database'=>$_POST['db_name']??'','username'=>$_POST['db_user']??'','password'=>$_POST['db_pass']??''],'timezone'=>'Asia/Kolkata','base_url'=>'','app_key'=>base64_encode(random_bytes(32))];
  file_put_contents(__DIR__.'/config.php','<?php return '.var_export($config,true).';');
  require_once __DIR__.'/includes/db.php';$pdo=DB::pdo();$mysql=$driver==='mysql';
  $auto=$mysql?'INT AUTO_INCREMENT PRIMARY KEY':'INTEGER PRIMARY KEY AUTOINCREMENT';$text=$mysql?'LONGTEXT':'TEXT';$ts=$mysql?'TIMESTAMP DEFAULT CURRENT_TIMESTAMP':'TEXT DEFAULT CURRENT_TIMESTAMP';
  $schema=[
   "CREATE TABLE IF NOT EXISTS trendscope_users(id $auto,name VARCHAR(120),email VARCHAR(190) UNIQUE,password_hash VARCHAR(255),role VARCHAR(40) DEFAULT 'admin',created_at $ts)",
   "CREATE TABLE IF NOT EXISTS trendscope_settings(key_name VARCHAR(190) PRIMARY KEY,value $text)",
   "CREATE TABLE IF NOT EXISTS trendscope_searches(id $auto,keyword VARCHAR(255),platforms $text,start_date VARCHAR(20),end_date VARCHAR(20),location_filter VARCHAR(255),language_filter VARCHAR(80),monitor_enabled INTEGER DEFAULT 0,status VARCHAR(50) DEFAULT 'created',created_by INTEGER,created_at $ts)",
   "CREATE TABLE IF NOT EXISTS trendscope_accounts(id $auto,platform VARCHAR(40),platform_account_id VARCHAR(255),username VARCHAR(255),display_name VARCHAR(255),followers BIGINT DEFAULT 0,profile_location VARCHAR(255),account_type VARCHAR(80),UNIQUE(platform,platform_account_id))",
   "CREATE TABLE IF NOT EXISTS trendscope_posts(id $auto,platform VARCHAR(40),platform_post_id VARCHAR(255),account_id INTEGER,text $text,post_url $text,published_at VARCHAR(40),language VARCHAR(30),location_name VARCHAR(255),location_region VARCHAR(255),location_country VARCHAR(255),latitude DOUBLE,longitude DOUBLE,location_source VARCHAR(80),location_confidence DOUBLE,sentiment_label VARCHAR(30),sentiment_score DOUBLE,sentiment_confidence DOUBLE,hashtags $text,created_at $ts,UNIQUE(platform,platform_post_id))",
   "CREATE TABLE IF NOT EXISTS trendscope_search_posts(search_id INTEGER,post_id INTEGER,PRIMARY KEY(search_id,post_id))",
   "CREATE TABLE IF NOT EXISTS trendscope_engagement(id $auto,post_id INTEGER,likes BIGINT DEFAULT 0,comments BIGINT DEFAULT 0,shares BIGINT DEFAULT 0,reposts BIGINT DEFAULT 0,quotes BIGINT DEFAULT 0,views BIGINT DEFAULT 0,score BIGINT DEFAULT 0,collected_at $ts)",
   "CREATE TABLE IF NOT EXISTS trendscope_alerts(id $auto,search_id INTEGER,alert_type VARCHAR(80),message $text,severity VARCHAR(20),created_at $ts)"
  ];
  foreach($schema as $sql)$pdo->exec($sql);
  $adminEmail=trim($_POST['admin_email']);$adminName=trim($_POST['admin_name']);$adminHash=password_hash($_POST['admin_password'],PASSWORD_DEFAULT);
  $st=$pdo->prepare('SELECT id FROM trendscope_users WHERE email=?');$st->execute([$adminEmail]);$existingAdmin=$st->fetch(PDO::FETCH_ASSOC);
  if($existingAdmin){$st=$pdo->prepare('UPDATE trendscope_users SET name=?,password_hash=?,role=? WHERE id=?');$st->execute([$adminName,$adminHash,'admin',$existingAdmin['id']]);}
  else{$st=$pdo->prepare('INSERT INTO trendscope_users(name,email,password_hash,role) VALUES(?,?,?,?)');$st->execute([$adminName,$adminEmail,$adminHash,'admin']);}
  $defaults=[['app_name',$config['app_name']],['youtube_api_key',''],['x_bearer_token',''],['rss_feeds',''],['meta_graph_version','v26.0'],['meta_app_id',''],['meta_app_secret',''],['meta_access_token',''],['instagram_ig_user_id',''],['instagram_access_token',''],['facebook_access_token',''],['facebook_page_ids',''],['reddit_client_id',''],['reddit_client_secret',''],['reddit_user_agent','TrendScopeAI/2.0.1 by approved-api-user'],['data_notice','Only public/authorized data should be collected.']];
  if($mysql)$st=$pdo->prepare('INSERT INTO trendscope_settings(key_name,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)');
  else $st=$pdo->prepare('INSERT INTO trendscope_settings(key_name,value) VALUES(?,?) ON CONFLICT(key_name) DO UPDATE SET value=excluded.value');
  foreach($defaults as $v)$st->execute($v);
  header('Location: login.php?installed=1');exit;
 }catch(Throwable $e){$error=$e->getMessage();if(file_exists(__DIR__.'/config.php'))@unlink(__DIR__.'/config.php');}
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Install TrendScope AI</title><link rel="stylesheet" href="assets/style.css"></head><body><div class="login-wrap"><div class="login-card"><h1>Install TrendScope AI</h1><p class="muted">One-time setup for your hPanel website.</p>
<div class="install-note"><b>Server check</b><br>
PHP <?=htmlspecialchars(PHP_VERSION)?> · PDO MySQL <?=extension_loaded('pdo_mysql')?'✓':'✕'?> · cURL <?=extension_loaded('curl')?'✓':'✕'?> · mbstring <?=extension_loaded('mbstring')?'✓':'✕'?> · OpenSSL <?=extension_loaded('openssl')?'✓':'✕'?> · SimpleXML <?=extension_loaded('simplexml')?'✓':'✕'?><br>
<small>For the recommended MySQL setup, PDO MySQL, cURL and mbstring should be enabled in PHP Configuration.</small>
</div><?php if($error):?><div class="alert error"><?=htmlspecialchars($error)?></div><?php endif;?><form method="post"><div class="field"><label>Portal name</label><input name="app_name" value="TrendScope AI" required></div><div class="field"><label>Database</label><select name="driver" id="driver" onchange="document.getElementById('mysql').style.display=this.value==='mysql'?'grid':'none'"><option value="mysql">MySQL / MariaDB — recommended for hPanel</option><option value="sqlite">SQLite — only if enabled</option></select><small>For Hostinger shared/cloud hosting, create an empty MySQL/MariaDB database in hPanel and enter its credentials below.</small></div><div id="mysql" style="display:grid" class="form-grid"><div class="field"><label>Host</label><input name="db_host" value="localhost"></div><div class="field"><label>Port</label><input name="db_port" value="3306"></div><div class="field"><label>Database</label><input name="db_name"></div><div class="field"><label>User</label><input name="db_user"></div><div class="field"><label>Password</label><input type="password" name="db_pass"></div></div><hr><div class="field"><label>Admin name</label><input name="admin_name" required></div><div class="field"><label>Admin email</label><input type="email" name="admin_email" required></div><div class="field"><label>Admin password</label><input type="password" name="admin_password" minlength="10" required></div><button class="btn primary">Install portal</button></form></div></div></body></html>
