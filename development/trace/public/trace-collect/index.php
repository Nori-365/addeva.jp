<?php
declare(strict_types=1);
require '/opt/addeva-trace/private/common.php';
trace_headers();
trace_require_host('addeva.jp');
$config=trace_config();
require TRACE_PRIVATE.'/developer-mode.php';
function respond(int $status): never { http_response_code($status);exit; }
if (empty($config['enabled'])) respond(503);
if ($_SERVER['REQUEST_METHOD']!=='POST') respond(405);
if (($_SERVER['HTTP_ORIGIN']??'')!==($config['origin']??'https://addeva.jp')) respond(403);
if (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && $_SERVER['HTTP_SEC_FETCH_SITE']!=='same-origin') respond(403);
if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json')) respond(415);
if ((int)($_SERVER['CONTENT_LENGTH']??0)>16384) respond(413);
$raw=file_get_contents('php://input',false,null,0,16385);
if ($raw===false || strlen($raw)>16384) respond(413);
try {$body=json_decode($raw,true,12,JSON_THROW_ON_ERROR);} catch(Throwable) {respond(400);}
if (!is_array($body) || !isset($body['events']) || !is_array($body['events']) || count($body['events'])<1 || count($body['events'])>12) respond(400);
$now=(int)round(microtime(true)*1000);
// Bound valid-shape POST attempts before SQLite work; no IP address stored.
$rate = fopen(TRACE_DATA . '/collector-rate', 'c+');
if ($rate === false) respond(503);
if (!flock($rate, LOCK_EX)) {fclose($rate);respond(503);}
$minute = intdiv($now, 60000);
$previous = explode(' ', trim((string)stream_get_contents($rate, 64)));
$n = ((int)($previous[0]??0)===$minute) ? (int)($previous[1]??0) : 0;
if ($n>=120) {flock($rate,LOCK_UN);fclose($rate);respond(429);}
rewind($rate);ftruncate($rate,0);fwrite($rate,$minute.' '.($n+1));fflush($rate);flock($rate,LOCK_UN);fclose($rate);
$idok=static fn($v)=>is_string($v)&&preg_match('/^[a-f0-9]{32}$/D',$v);
$visitor=$body['visitor']??null;$session=$body['session']??null;
if (!$idok($visitor)||!$idok($session)) respond(400);
$allowed=['page_view','view_item','amazon_click','contact_success','heartbeat'];
$source=in_array($body['source']??'', ['facebook_paid','facebook','zalo','google','direct','internal','other'],true)?$body['source']:'other';
$device=in_array($body['device']??'', ['Android','iPhone','iPad','Desktop','Other'],true)?$body['device']:'Other';
$browser=in_array($body['browser']??'', ['Chrome','Safari','Firefox','Edge','Facebook','Other'],true)?$body['browser']:'Other';
$test=($body['test']??false)===true?1:0;
try {
  $db=trace_db();
  // Bound storage growth even if cleanup fails. SQLite's file may retain free pages.
  $limit = max(16, min(1024, (int)($config['max_db_mib'] ?? 128))) * 1048576;
  $pageSize = (int)$db->query('PRAGMA page_size')->fetchColumn();
  $db->exec('PRAGMA max_page_count=' . intdiv($limit, $pageSize));
  if ((int)$db->query('PRAGMA page_count')->fetchColumn() * $pageSize >= $limit) respond(507);
  $db->beginTransaction();
  $existing=trace_query($db,'SELECT visitor,is_developer FROM events WHERE session_id=? LIMIT 1',[$session]);
  if ($existing && $existing[0]['visitor']!==$visitor) {$db->rollBack();respond(409);}
  // A manually changed existing session always takes precedence over the browser mode.
  $developer=$existing?(int)$existing[0]['is_developer']:(trace_mode_valid($_COOKIE[TRACE_MODE_COOKIE]??null,$config)?1:0);
  $day=trace_bounds(date('Y-m-d'))[0];
  $count=(int)trace_query($db,'SELECT COUNT(*) AS n FROM events WHERE received>=? AND session_id=?',[$day,$session])[0]['n'];
  $total=(int)trace_query($db,'SELECT COUNT(*) AS n FROM events WHERE received>=?',[$day])[0]['n'];
  if ($total+count($body['events'])>30000 || $count+count($body['events'])>1500) {$db->rollBack();respond(429);}
  $insert=$db->prepare('INSERT OR IGNORE INTO events(event_id,visitor,session_id,page_id,occurred,received,kind,path,seconds,product,variation,quantity,source,device,browser,test,is_developer) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
  $beat=$db->prepare("UPDATE events SET seconds=MAX(COALESCE(seconds,0),?) WHERE visitor=? AND session_id=? AND page_id=? AND kind='page_view'");
  foreach($body['events'] as $e){
    if(!is_array($e)||!$idok($e['id']??null)||!$idok($e['page']??null)||!in_array($e['kind']??null,$allowed,true)) continue;
    $path=trace_path(is_string($e['path']??null)?$e['path']:'');if($path==='')continue;
    $seconds=is_int($e['seconds']??null)?max(0,min(1800,$e['seconds'])):null;
    if($e['kind']==='heartbeat'){if($seconds!==null)$beat->execute([$seconds,$visitor,$session,$e['page']]);continue;}
    $occurred=is_int($e['at']??null)?max($now-86400000,min($now,$e['at'])):$now;
    $quantity=is_int($e['quantity']??null)?max(1,min(999,$e['quantity'])):null;
    $insert->execute([$e['id'],$visitor,$session,$e['page'],$occurred,$now,$e['kind'],$path,$e['kind']==='page_view'?$seconds:null,trace_item($e['product']??null),trace_item($e['variation']??null),$quantity,$source,$device,$browser,$test,$developer]);
  }
  $db->commit();respond(204);
} catch(Throwable $e) {
  if(isset($db)&&$db->inTransaction())$db->rollBack();
  $log='TRACE collector failed: '.get_class($e);
  if($e instanceof PDOException){
    // Log diagnostic codes only; never exception messages, SQL or event data.
    $state=(string)($e->errorInfo[0]??$e->getCode());
    $code=(string)($e->errorInfo[1]??'');
    $log.=' SQLSTATE='.(preg_match('/^[A-Z0-9]{5}$/D',$state)?$state:'unknown')
         .' SQLiteCode='.(preg_match('/^[0-9]{1,10}$/D',$code)?$code:'unknown');
  }
  error_log($log);
  respond(503);
}
