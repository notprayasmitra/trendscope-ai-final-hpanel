<?php
function http_request(string $method,string $url,array $headers=[],$body=null,$timeout=20):array{
 if(!function_exists('curl_init')) throw new Exception('PHP cURL extension is not enabled.');
 $ch=curl_init($url);
 $opts=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>$timeout,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_USERAGENT=>'TrendScopeAI/2.0 (+public-authorized-research-analytics)'];
 $method=strtoupper($method);
 if($method!=='GET'){$opts[CURLOPT_CUSTOMREQUEST]=$method;if($body!==null)$opts[CURLOPT_POSTFIELDS]=$body;}
 curl_setopt_array($ch,$opts);
 if($headers)curl_setopt($ch,CURLOPT_HTTPHEADER,$headers);
 $resp=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);
 if($resp===false)throw new Exception('Network error: '.$err);
 return ['status'=>$code,'body'=>$resp];
}

function http_json(string $url,array $headers=[],$timeout=20):array{
 $r=http_request('GET',$url,$headers,null,$timeout);$j=json_decode($r['body'],true);
 if($r['status']>=400){$msg=$j['error']['message']??$j['detail']??$j['message']??('HTTP '.$r['status']);throw new Exception((string)$msg);}
 if(!is_array($j))throw new Exception('Invalid JSON response');return $j;
}

function http_post_form_json(string $url,array $data,array $headers=[],$timeout=20):array{
 $headers[]='Content-Type: application/x-www-form-urlencoded';
 $r=http_request('POST',$url,$headers,http_build_query($data),$timeout);$j=json_decode($r['body'],true);
 if($r['status']>=400){$msg=$j['error_description']??$j['error']['message']??$j['message']??('HTTP '.$r['status']);throw new Exception((string)$msg);}
 if(!is_array($j))throw new Exception('Invalid JSON response');return $j;
}

function http_text(string $url,array $headers=[],$timeout=20):string{
 $r=http_request('GET',$url,$headers,null,$timeout);if($r['status']>=400)throw new Exception('HTTP '.$r['status']);return $r['body'];
}
