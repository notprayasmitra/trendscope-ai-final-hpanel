<?php
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function setting($k,$d=''){try{$r=DB::one('SELECT value FROM trendscope_settings WHERE key_name=?',[$k]);return $r?$r['value']:$d;}catch(Throwable $e){return $d;}}
function set_setting($k,$v){$c=require __DIR__.'/../config.php';if(($c['db_driver']??'sqlite')==='mysql')DB::exec('INSERT INTO trendscope_settings(key_name,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',[$k,$v]);else DB::exec('INSERT INTO trendscope_settings(key_name,value) VALUES(?,?) ON CONFLICT(key_name) DO UPDATE SET value=excluded.value',[$k,$v]);}
function fmt_num($n){$n=(float)$n;if($n>=1000000)return round($n/1000000,1).'M';if($n>=1000)return round($n/1000,1).'K';return number_format($n);}
function platform_badge($p){$p=strtolower($p);return '<span class="badge platform '.h($p).'">'.h(strtoupper($p)).'</span>';}
function sentiment_badge($s){$s=strtolower($s?:'neutral');return '<span class="badge sentiment '.h($s).'">'.h(ucfirst($s)).'</span>';}
function query_search_id():int{return max(0,(int)($_GET['search_id']??$_POST['search_id']??0));}
function flash($t,$m){$_SESSION['flash'][]=['type'=>$t,'msg'=>$m];}
function csrf_token(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(24));return $_SESSION['csrf'];}
function csrf_field(){return '<input type="hidden" name="csrf" value="'.h(csrf_token()).'">';}
function verify_csrf(){if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??''))throw new Exception('Invalid request token.');}
