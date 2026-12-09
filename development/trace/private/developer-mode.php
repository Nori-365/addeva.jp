<?php
declare(strict_types=1);
const TRACE_MODE_COOKIE='addeva_trace_developer';
const TRACE_MODE_STATUS='addeva_trace_developer_status';
function trace_mode_sign(string $payload,array $config):string {
    return hash_hmac('sha256','TRACE-mode-v1:'.$payload,(string)$config['password_hash']);
}
function trace_mode_issue(array $config):string {
    $payload=(time()+31536000).'.'.bin2hex(random_bytes(16));
    return $payload.'.'.trace_mode_sign($payload,$config);
}
function trace_mode_valid(mixed $token,array $config):bool {
    if(empty($config['password_hash'])||!is_string($token)||!preg_match('/^([0-9]{10})\.([a-f0-9]{32})\.([a-f0-9]{64})$/D',$token,$m))return false;
    return (int)$m[1]>time()&&hash_equals(trace_mode_sign($m[1].'.'.$m[2],$config),$m[3]);
}
function trace_mode_cookie(string $name,string $path,string $token,int $expires):bool {
    return setcookie($name,$token,['expires'=>$expires,'path'=>$path,'secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
}
function trace_mode_csrf(array $config):string {
    return hash_hmac('sha256','TRACE-mode-csrf-v1',(string)$config['password_hash']);
}
function trace_mode_auth(array $config):void {
    if(empty($config['admin_user'])||empty($config['password_hash'])){http_response_code(503);exit('TRACE is not configured.');}
    if(!isset($_SERVER['PHP_AUTH_USER'],$_SERVER['PHP_AUTH_PW'])){
        header('WWW-Authenticate: Basic realm="ADDEVA TRACE"');http_response_code(401);exit('Authentication required.');
    }
    // Fixed 256 buckets. Do not persist raw IP addresses.
    umask(0077);
    $fp=fopen(TRACE_DATA.'/mode-auth-rate','c+');
    if($fp===false){http_response_code(503);exit(tr('TRACE unavailable.'));}
    if(!flock($fp,LOCK_EX)){fclose($fp);http_response_code(503);exit(tr('TRACE unavailable.'));}
    $ok=false;$limited=false;
    try {
        $slot='b'.substr(hash_hmac('sha256',(string)($_SERVER['REMOTE_ADDR']??''),(string)$config['password_hash']),0,2);
        $window=intdiv(time(),300);
        $saved=json_decode((string)stream_get_contents($fp,16384),true);
        $counts=is_array($saved)&&($saved['window']??null)===$window&&is_array($saved['counts']??null)?$saved['counts']:[];
        $n=(int)($counts[$slot]??0);
        if($n>=8)$limited=true;
        else {
            $ok=hash_equals((string)$config['admin_user'],(string)$_SERVER['PHP_AUTH_USER'])&&password_verify((string)$_SERVER['PHP_AUTH_PW'],(string)$config['password_hash']);
            if($ok)unset($counts[$slot]);else $counts[$slot]=$n+1;
            rewind($fp);ftruncate($fp,0);fwrite($fp,json_encode(['window'=>$window,'counts'=>$counts],JSON_THROW_ON_ERROR));fflush($fp);
        }
    } finally {flock($fp,LOCK_UN);fclose($fp);}
    if($limited){header('Retry-After: 300');http_response_code(429);exit(tr('Too many attempts. Try again in 5 minutes.'));}
    if(!$ok){header('WWW-Authenticate: Basic realm="ADDEVA TRACE"');http_response_code(401);exit('Authentication required.');}
}
