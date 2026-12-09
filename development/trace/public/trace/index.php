<?php
declare(strict_types=1);
require '/opt/addeva-trace/private/common.php';
trace_headers();trace_require_host('dev.addeva.jp');$config=trace_config();trace_auth($config);
require TRACE_PRIVATE.'/i18n.php';$traceLang=trace_language('/trace/');
$today=new DateTimeImmutable('today');$first=$today->modify('-29 days');$day=$_GET['day']??'';$sid=$_GET['session']??'';
if(!is_string($day)||($day!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)||$day<$first->format('Y-m-d')||$day>$today->format('Y-m-d')||!checkdate((int)substr($day,5,2),(int)substr($day,8,2),(int)substr($day,0,4))))) {http_response_code(400);exit(tr('Invalid date'));}
if(!is_string($sid)||($sid!==''&&(!preg_match('/^[a-f0-9]{32}$/D',$sid)||$day===''))) {http_response_code(400);exit(tr('Invalid session'));}
$days=[];for($d=$first;$d<=$today;$d=$d->modify('+1 day'))$days[$d->format('Y-m-d')]=['pv'=>0,'uu'=>0,'sessions'=>0];
$sessions=[];$events=[];$relatedSessions=[];$visitNumbers=[];$includeTest=($_GET['test']??'')==='1';$includeDeveloper=$sid==='' && ($_GET['developer']??'')==='1';
// Explicit review of a marked session is scoped to that detail URL only.
$reviewDeveloper=$sid!=='' && ($_GET['review']??'')==='1';
$sourceOptions=['facebook_paid'=>'Facebook広告','facebook'=>'Facebook','google'=>'Google','direct'=>'直接','zalo'=>'Zalo','internal'=>'サイト内','other'=>'その他'];
$sourceFilter=$_GET['source']??'';
if(!is_string($sourceFilter)||($sourceFilter!==''&&!isset($sourceOptions[$sourceFilter]))){http_response_code(400);exit(tr('Invalid source'));}
function trace_filter(bool $includeTest,bool $includeDeveloper,string $source='',string $alias=''): string {
    $p=$alias===''?'':$alias.'.';
    $parts=[$includeTest?'1=1':$p.'test=0',$includeDeveloper?'1=1':$p.'is_developer=0'];
    // Source is restricted to the fixed allowlist before reaching SQL.
    if($source!=='')$parts[]=$p."source='".$source."'";
    return implode(' AND ',$parts);
}
$rankWhere=trace_filter($includeTest,$includeDeveloper);
$where=trace_filter($includeTest,$includeDeveloper||$reviewDeveloper,$sourceFilter);
$detailWhere=trace_filter($includeTest,$reviewDeveloper);
function developer_token(string $sid,array $config):string {
    return hash_hmac('sha256','TRACE-developer-v1:'.$sid,(string)$config['password_hash']);
}

/* Page master: dashboard-only labels; recorded event paths remain untouched. */
function pm_text(string $ja,string $vi): string {
    global $traceLang;
    return $traceLang==='vi'?$vi:$ja;
}
function pm_read(PDO $db): array {
    return trace_query($db,'SELECT page_code,url_pattern,name_ja,name_vi,sort_order FROM page_master ORDER BY sort_order,page_code');
}
function pm_revision(array $rows): string {
    return hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
}
function pm_token(string $sid,array $config): string {
    return hash_hmac('sha256','TRACE-page-master-v1:'.$sid,(string)$config['password_hash']);
}
function pm_regex(string $pattern): string {
    return '~(*LIMIT_MATCH=10000)(*LIMIT_DEPTH=1000)'.$pattern.'~D';
}
function pm_name(string $path,array $rows): ?string {
    global $traceLang;
    foreach($rows as $row){
        if(@preg_match(pm_regex($row['url_pattern']),$path)===1)
            return $row[$traceLang==='vi'?'name_vi':'name_ja'];
    }
    return null;
}
function pm_public_link(string $path): bool {
    // Only a recorded, canonical public URL can become a link.
    return $path!=='' && $path!=='/other/' && $path!=='/order-received/'
        && trace_path($path)===$path;
}
function pm_fail(int $status,string $ja,string $vi): never {
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit(pm_text($ja,$vi));
}
function pm_save(string $sid,array $config,array $returnParams): never {
    $origin=$_SERVER['HTTP_ORIGIN']??'';
    $fetchSite=$_SERVER['HTTP_SEC_FETCH_SITE']??'';
    if($sid===''||!is_string($_POST['csrf']??null)||!hash_equals(pm_token($sid,$config),$_POST['csrf'])
        ||($origin!==''&&$origin!=='null'&&$origin!=='https://dev.addeva.jp')
        ||($fetchSite!==''&&$fetchSite!=='same-origin')){
        pm_fail(403,'登録リクエストが拒否されました。詳細画面を開き直してください。','Yêu cầu bị từ chối. Hãy mở lại chi tiết phiên.');
    }
    $input=$_POST['rows']??[];
    $revision=$_POST['revision']??null;
    if(($_POST['complete']??null)!=='1'||!is_array($input)||count($input)>200
        ||!is_string($revision)||!preg_match('/^[a-f0-9]{64}$/D',$revision)){
        pm_fail(400,'フォームが不完全です。戻って確認してください。','Biểu mẫu không đầy đủ. Hãy quay lại kiểm tra.');
    }
    $rows=[];$codes=[];$patterns=[];
    foreach($input as $row){
        $n=count($rows)+1;
        $valid=is_array($row);
        foreach(['page_code','url_pattern','name_ja','name_vi'] as $key){
            if(!is_string($row[$key]??null)){$valid=false;break;}
        }
        if(!$valid)pm_fail(400,'行 '.$n.'：入力項目が不足しています。','Dòng '.$n.': thiếu dữ liệu.');
        $code=trim($row['page_code']);$pattern=trim($row['url_pattern']);
        $ja=trim($row['name_ja']);$vi=trim($row['name_vi']);
        if(!preg_match('/^[A-Za-z0-9_-]{1,64}$/D',$code)||$pattern===''||strlen($pattern)>500
            ||$ja===''||$vi===''||strlen($ja)>300||strlen($vi)>300
            ||preg_match('//u',$ja)!==1||preg_match('//u',$vi)!==1
            ||@preg_match(pm_regex($pattern),'')===false
            ||isset($codes[$code])||isset($patterns[$pattern])){
            pm_fail(400,'行 '.$n.'：コード・正規表現・ページ名または重複を確認してください。','Dòng '.$n.': kiểm tra mã, biểu thức chính quy, tên trang hoặc dữ liệu trùng.');
        }
        $codes[$code]=true;$patterns[$pattern]=true;
        $rows[]=[$code,$pattern,$ja,$vi,$n];
    }
    $write=null;
    try{
        $write=trace_db();$write->beginTransaction();
        if(!hash_equals(pm_revision(pm_read($write)),$revision)){
            $write->rollBack();
            pm_fail(409,'別の操作でマスターが更新されました。画面を再読み込みしてください。','Danh mục đã được cập nhật. Hãy tải lại trang.');
        }
        $write->exec('DELETE FROM page_master');
        $stmt=$write->prepare('INSERT INTO page_master(page_code,url_pattern,name_ja,name_vi,sort_order) VALUES(?,?,?,?,?)');
        foreach($rows as $row)$stmt->execute($row);
        $write->commit();
    }catch(Throwable $e){
        if($write instanceof PDO&&$write->inTransaction())$write->rollBack();
        error_log('TRACE page master save: '.get_class($e));
        pm_fail(503,'保存できませんでした。既存の登録は変更していません。','Không thể lưu. Danh mục hiện có không bị thay đổi.');
    }
    header('Location: ?'.http_build_query($returnParams),true,303);exit;
}

if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'&&($_POST['action']??null)==='page_master'){
    pm_save($sid,$config,array_filter(['day'=>$day,'session'=>$sid,'review'=>$reviewDeveloper?'1':'','source'=>$sourceFilter,'test'=>$includeTest?'1':'','lang'=>$traceLang]));
}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    // A legitimate same-origin form POST can have Origin: null under no-referrer.
    // Require the authenticated session-bound CSRF token and reject cross-site metadata.
    $origin=$_SERVER['HTTP_ORIGIN']??'';
    $fetchSite=$_SERVER['HTTP_SEC_FETCH_SITE']??'';
    $reason='';
    if($sid==='' || ($_POST['action']??'')!=='developer' ||
       !in_array($_POST['value']??null,['0','1'],true)) $reason='form';
    elseif(!is_string($_POST['csrf']??null) || !hash_equals(developer_token($sid,$config),$_POST['csrf'])) $reason='csrf';
    elseif($origin!=='' && $origin!=='null' && $origin!=='https://dev.addeva.jp') $reason='origin';
    elseif($fetchSite!=='' && $fetchSite!=='same-origin') $reason='fetch-site';
    if($reason!==''){
        error_log('TRACE developer POST rejected: '.$reason);
        http_response_code(403);exit(tr('登録リクエストが拒否されました。セッション詳細を開き直して再操作してください。'));
    }
    try {
        $write=trace_db();
        // Only one indexed session is updated. No collector code or heartbeat changes.
        $stmt=$write->prepare('UPDATE events SET is_developer=? WHERE session_id=?');
        $stmt->execute([(int)$_POST['value'],$sid]);
        $stmt->closeCursor();$write=null;
    }catch(Throwable $e){error_log('TRACE developer update: '.get_class($e));http_response_code(503);exit(tr('更新できませんでした。再度お試しください。'));}
    // Both marking and cancelling return to the default, clean daily list.
    $params=['day'=>$day];
    if($sourceFilter!=='')$params['source']=$sourceFilter;
    if($includeTest)$params['test']='1';
    header('Location: ?'.http_build_query($params),true,303);exit;
}

function trace_csv_date(mixed $value): ?DateTimeImmutable {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)) return null;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    return $d && $d->format('Y-m-d') === $value ? $d : null;
}
function trace_csv_row($out,array $row): void {
    foreach ($row as &$value) {
        if (is_string($value) && preg_match('/^[=+@\-\t\r\n]/',$value)) $value = "'".$value;
    }
    unset($value);
    if (fputcsv($out,$row,',','"','') === false) throw new RuntimeException('CSV write failed');
}
function trace_export_csv(DateTimeImmutable $today,DateTimeImmutable $first,bool $includeTest,string $sourceFilter): never {
    // Analysis exports must never contain marked developer sessions, even via a crafted URL.
    $includeDeveloper=false;
    $from=trace_csv_date($_GET['from']??null);
    $to=trace_csv_date($_GET['to']??null);
    if (!$from || !$to || $from>$to || $to>$today || $from->diff($to)->days>6) {
        http_response_code(400);
        exit(tr('開始日・終了日を正しく指定してください（最大7日間・未来日不可）。ブラウザの戻る操作で再指定できます。'));
    }
    $a=$from->getTimestamp()*1000;
    $b=$to->modify('+1 day')->getTimestamp()*1000;
    // Match the current dashboard's rolling 30-day rank window for recent exports.
    // Older exports use a historical 30-day window ending at the selected end date.
    $rankStart=($from >= $first ? $first : $to->modify('-29 days'));
    $rankEnd=($from >= $first ? $today : $to);
    $lo=$rankStart->getTimestamp()*1000;
    $hi=$rankEnd->modify('+1 day')->getTimestamp()*1000;
    $filter=trace_filter($includeTest,$includeDeveloper);
    $periodFilter=trace_filter($includeTest,$includeDeveloper,$sourceFilter);
    $outerFilter=trace_filter($includeTest,$includeDeveloper,$sourceFilter,'e');
    $out=null;
    try {
        $db=trace_db(true);
        $sql="WITH period_visitors AS (
            SELECT DISTINCT visitor FROM events WHERE occurred>=? AND occurred<? AND $periodFilter
        ), visits AS (
            SELECT visitor,session_id,MIN(occurred) AS first
            FROM events WHERE occurred>=? AND occurred<? AND $filter
            AND visitor IN (SELECT visitor FROM period_visitors)
            GROUP BY visitor,session_id
        ), ranked AS (
            SELECT visitor,session_id,first,
            ROW_NUMBER() OVER(PARTITION BY visitor ORDER BY first,session_id) AS visit_number
            FROM visits
        )
        SELECT e.visitor,e.session_id,e.page_id,e.event_id,e.occurred,e.received,
               e.kind,e.path,e.seconds,e.product,e.variation,e.quantity,e.source,e.device,e.browser,e.test,
               r.visit_number,r.first AS session_first,e.is_developer
        FROM events e LEFT JOIN ranked r ON r.visitor=e.visitor AND r.session_id=e.session_id
        WHERE e.occurred>=? AND e.occurred<? AND $outerFilter
        ORDER BY e.occurred,CASE e.kind WHEN 'page_view' THEN 0 ELSE 1 END,e.received,e.rowid";
        $stmt=$db->prepare($sql);
        $stmt->execute([$a,$b,$lo,$hi,$a,$b]);
        // Buffer to a temporary stream (spill to disk after 2 MiB), not a full PHP array.
        $out=fopen('php://temp/maxmemory:2097152','w+b');
        if ($out===false) throw new RuntimeException('CSV stream unavailable');
        if(fwrite($out,"\xEF\xBB\xBF")!==3) throw new RuntimeException('CSV BOM failed');
        trace_csv_row($out,['occurred_at_utc7','visitor_id','session_id','visit_number','session_first_at_utc7','page_id','event_id','event_type','event_label_ja','page_path','visible_seconds','product','variation','quantity','source','device','browser','is_test','received_at_utc7','occurred_ms','received_ms','visit_rank_window_start','visit_rank_window_end','is_developer']);
        while($e=$stmt->fetch()){
            trace_csv_row($out,[
                date('Y-m-d H:i:s',intdiv((int)$e['occurred'],1000)),$e['visitor'],$e['session_id'],$e['visit_number'],
                $e['session_first']===null?null:date('Y-m-d H:i:s',intdiv((int)$e['session_first'],1000)),$e['page_id'],$e['event_id'],$e['kind'],trace_label($e['kind']),
                $e['path'],$e['seconds'],$e['product'],$e['variation'],$e['quantity'],$e['source'],$e['device'],$e['browser'],(int)$e['test'],
                date('Y-m-d H:i:s',intdiv((int)$e['received'],1000)),(int)$e['occurred'],(int)$e['received'],$rankStart->format('Y-m-d'),$rankEnd->format('Y-m-d'),(int)$e['is_developer']
            ]);
        }
        $stmt->closeCursor();
        $db=null;
        $size=ftell($out);
        if($size===false||!rewind($out)) throw new RuntimeException('CSV stream failed');
    } catch(Throwable $e) {
        if(is_resource($out)) fclose($out);
        error_log('TRACE CSV: '.get_class($e));
        http_response_code(503);exit(tr('CSVの作成に失敗しました。期間を短くして再試行してください。'));
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="ADDEVA_TRACE_'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv"');
    header('Content-Length: '.$size);
    fpassthru($out);fclose($out);exit;
}

/* Export the saved page master only, preserving the actual matching order. */
function pm_export_csv(): never {
    $out=null;
    try {
        $db=trace_db(true);
        $rows=pm_read($db);
        $db=null;
        $out=fopen('php://temp','w+b');
        if($out===false)throw new RuntimeException('CSV stream unavailable');
        if(fwrite($out,"\xEF\xBB\xBF")!==3)throw new RuntimeException('CSV BOM failed');
        trace_csv_row($out,['sort_order','page_code','url_pattern','name_ja','name_vi']);
        foreach($rows as $row){
            trace_csv_row($out,[(int)$row['sort_order'],$row['page_code'],$row['url_pattern'],$row['name_ja'],$row['name_vi']]);
        }
        $size=ftell($out);
        if($size===false||!rewind($out))throw new RuntimeException('CSV stream failed');
    }catch(Throwable $e){
        if(is_resource($out))fclose($out);
        error_log('TRACE page master CSV: '.get_class($e));
        pm_fail(503,'ページ名マスターのCSVを作成できませんでした。','Không thể tạo CSV danh mục tên trang.');
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="ADDEVA_TRACE_page_master_'.date('Ymd_His').'.csv"');
    header('Content-Length: '.$size);
    fpassthru($out);fclose($out);exit;
}

if(($_SERVER['REQUEST_METHOD']??'GET')==='GET'&&($_GET['export']??'')==='page_master_csv') pm_export_csv();
if(($_GET['export']??'')==='csv') trace_export_csv($today,$first,$includeTest,$sourceFilter);

    try{$db=trace_db(true);[$lo]=trace_bounds($first->format('Y-m-d'));[, $hi]=trace_bounds($today->format('Y-m-d'));
    foreach(trace_query($db,"SELECT date(occurred/1000,'unixepoch','+7 hours') AS day, SUM(kind='page_view') AS pv, COUNT(DISTINCT CASE WHEN kind='page_view' THEN visitor END) AS uu, COUNT(DISTINCT session_id) AS sessions FROM events WHERE occurred>=? AND occurred<? AND $where GROUP BY day",[$lo,$hi]) as $r)if(isset($days[$r['day']]))$days[$r['day']]=['pv'=>(int)$r['pv'],'uu'=>(int)$r['uu'],'sessions'=>(int)$r['sessions']];
    if($day!==''){[$a,$b]=trace_bounds($day);$sessions=trace_query($db,"SELECT session_id,MIN(occurred) AS first, MAX(occurred) AS last,SUM(kind='page_view') AS pv,SUM(kind='amazon_click') AS amazon_clicks,SUM(kind='contact_success') AS contact_successes,source,device,browser,MAX(is_developer) AS is_developer FROM events WHERE occurred>=? AND occurred<? AND $where GROUP BY session_id ORDER BY first DESC",[$a,$b]);
    if($sid==='' && $sessions){
        // Rank distinct visits over the same 30-day window as the detail navigation.
        // Only visitors present on the selected day are needed; one batched read.
        $visits=trace_query($db,"SELECT visitor,session_id,MIN(occurred) AS first FROM events WHERE occurred>=? AND occurred<? AND $rankWhere AND visitor IN (SELECT DISTINCT visitor FROM events WHERE occurred>=? AND occurred<? AND $where) GROUP BY visitor,session_id ORDER BY visitor ASC,first ASC,session_id ASC",[$lo,$hi,$a,$b]);
        $ranks=[];
        $daySessions=array_fill_keys(array_column($sessions,'session_id'),true);
        foreach($visits as $visit){
            $visitor=$visit['visitor'];
            $ranks[$visitor]=($ranks[$visitor]??0)+1;
            if(isset($daySessions[$visit['session_id']]))$visitNumbers[$visit['session_id']]=$ranks[$visitor];
        }
    }
    if($sid!=='' && in_array($sid,array_column($sessions,'session_id'),true)){
        $events=trace_query($db,"SELECT page_id,visitor,occurred,kind,path,seconds,product,variation,quantity,test,is_developer FROM events WHERE session_id=? AND occurred>=? AND occurred<? AND $detailWhere ORDER BY occurred,CASE kind WHEN 'page_view' THEN 0 ELSE 1 END,received,rowid",[$sid,$lo,$hi]);
        // Same pseudonymous browser only; reuse the existing date window and test filter.
        if($events && $events[0]['visitor']!=='' && (int)$events[0]['is_developer']===0){
            $relatedSessions=trace_query($db,"SELECT session_id,MIN(occurred) AS first FROM events WHERE visitor=? AND occurred>=? AND occurred<? AND $rankWhere GROUP BY session_id ORDER BY first ASC,session_id ASC",[$events[0]['visitor'],$lo,$hi]);
        }
    }}
    }catch(Throwable $e){error_log('TRACE dashboard: '.get_class($e));http_response_code(503);exit(tr('TRACE database unavailable.'));}
// Display-only grouping: keep page timing and actual interaction rows unchanged.
function trace_display_events(array $events): array {
    $pages = [];
    $key = static fn(array $e): string => $e['page_id'].'|'.$e['path'].'|'.(int)$e['test'];
    foreach ($events as $i => $e) {
        if ($e['kind'] === 'page_view' && $e['page_id'] !== '') $pages[$key($e)] = $i;
    }
    foreach ($events as $i => $e) {
        if ($e['kind'] !== 'view_item' || $e['page_id'] === '' || !isset($pages[$key($e)])) continue;
        $j = $pages[$key($e)];
        $events[$j]['kind'] = 'view_item';
        if ($e['product'] !== '' || $e['variation'] !== '') {
            $itemKey = $e['product'].'|'.$e['variation'];
            $events[$j]['viewed_items'][$itemKey] = $e;
        }
        unset($events[$i]);
    }
    return array_values($events);
}
// Sum only recorded page visibility before display-only event grouping.
$totalVisibleSeconds = null;
foreach ($events as $e) {
    if ($e['kind'] === 'page_view' && $e['seconds'] !== null) {
        $totalVisibleSeconds = ($totalVisibleSeconds ?? 0) + (int)$e['seconds'];
    }
}
$events = trace_display_events($events);
function url(array $params=[]):string{global $includeTest,$sourceFilter;if($includeTest)$params['test']='1';if($sourceFilter!==''&&!array_key_exists('source',$params))$params['source']=$sourceFilter;if(($params['source']??null)==='')unset($params['source']);return '?'.http_build_query($params);}
function h(mixed $x):string{return trace_e($x);}
function src(string $s):string{global $sourceOptions;return tr($sourceOptions[$s]??$s);}
function timeLabel(?int $s):string{global $traceLang;return $s===null?'—':number_format($s).($traceLang==='vi'?' giây':' 秒');}
function totalTimeLabel(?int $s): string {
    if ($s === null) return '—';
    $hours = intdiv($s,3600);
    $minutes = intdiv($s%3600,60);
    global $traceLang;
    if($traceLang==='vi')return ($hours>0?$hours.' giờ ':'').(($hours>0||$minutes>0)?$minutes.' phút ':'').($s%60).' giây';
    return ($hours>0 ? $hours.'時間' : '').(($hours>0||$minutes>0) ? $minutes.'分' : '').($s%60).'秒';
}
$max=max(1,...array_column($days,'pv'));
$selected=null;foreach($sessions as $s)if($s['session_id']===$sid)$selected=$s;
$pageMaster=[];$pageMasterReady=false;
if($sid!==''&&$selected){
    try{$pageMaster=pm_read($db);$pageMasterReady=true;}
    catch(Throwable $e){error_log('TRACE page master read: '.get_class($e));}
}
$detailParams=array_filter(['day'=>$day,'session'=>$sid,'review'=>$reviewDeveloper?'1':'','source'=>$sourceFilter,'test'=>$includeTest?'1':'','lang'=>$traceLang]);
if($sid!==''&&!$selected){
    // Old links to a newly excluded session must not re-enable the developer filter.
    header('Location: '.url(['day'=>$day]),true,303);exit;
}
// Authorize only the chart initialization and one-page filter reset scripts.
$chartNonce='';
if($day===''||$includeDeveloper||$sid!==''){
    $chartNonce=base64_encode(random_bytes(18));
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'; script-src 'nonce-".$chartNonce."'");
}
?><!doctype html><html lang="<?=h($traceLang)?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ADDEVA TRACE</title><style>
*{box-sizing:border-box}body{margin:0;background:#f2f5f8;color:#172938;font-family:system-ui,-apple-system,"Noto Sans JP",sans-serif;font-size:14px}header{background:#142b3a;color:white;padding:18px 5%;display:flex;align-items:center;justify-content:space-between;gap:12px}header a{color:white;text-decoration:none}header strong{font-size:21px;letter-spacing:.1em}header small{color:#b9c9d5}.langs{display:flex;gap:10px;align-items:center;white-space:nowrap}.langs a{padding:4px 7px;border-radius:4px}.langs a[aria-current]{background:#e6f1f4;color:#142b3a}header{flex-wrap:wrap}main{max-width:1200px;margin:24px auto;padding:0 20px}h1{font-size:25px;margin:12px 0}h2{font-size:19px;margin:0 0 17px}.panel{background:white;border:1px solid #dce4ea;border-radius:12px;padding:20px;margin:16px 0}.sub{color:#526979;font-size:12px}.crumb{color:#527086;margin:15px 0}.crumb a,a{color:#176c91}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:16px 0}.stat{background:white;border:1px solid #dce4ea;border-radius:10px;padding:18px}.stat b{font-size:30px;display:block;margin-top:6px}.legend{display:flex;gap:20px;margin-bottom:12px}.key{display:inline-block;width:12px;height:12px;border-radius:2px;margin-right:6px}.pv{background:#21799e}.uu{background:#8bc1c4}.chartscroll,.tablewrap{overflow-x:auto}.chartscroll{direction:ltr;max-width:100%;min-width:0}.chart{direction:ltr;min-width:960px;display:grid;grid-template-columns:repeat(30,minmax(0,1fr));gap:3px;padding:4px 0 0;border-bottom:1px solid #dfe7ed}.barlink{text-align:center;display:block;text-decoration:none;color:#4b6172;padding:5px 1px 8px;border-radius:5px}.barlink:hover,.barlink:focus-visible{background:#e1eff5;outline:2px solid #21799e}.bars{height:230px;display:flex;gap:2px;align-items:end;justify-content:center;background:repeating-linear-gradient(to top,transparent 0,transparent 56px,#e9eef1 56px,#e9eef1 57px)}.bar{width:42%;min-height:0;border-radius:3px 3px 0 0}.dlabel{font-size:10px;white-space:nowrap;display:block;margin-top:6px}.today{font-weight:700;color:#176c91}table{border-collapse:collapse;width:100%;font-size:13px}th{text-align:left;background:#f2f6f9;font-size:12px;color:#526979}th,td{padding:11px 9px;border-bottom:1px solid #e7edf1;vertical-align:top}tbody tr:hover{background:#f7fbfd}td.path{overflow-wrap:anywhere;min-width:150px}td.num{white-space:nowrap;text-align:right}.event{font-weight:600;color:#a25b12}.contact_success{color:#17805a}.demo{background:#fff0d4;border:1px solid #e8cc8e;color:#805411;padding:10px 14px;border-radius:7px}.empty{text-align:center;color:#687d8a;padding:30px}.pill{display:inline-block;padding:3px 8px;background:#e6f1f4;border-radius:5px;color:#245c72}.right{float:right}.back{display:inline-block;margin:10px 0}.summary{display:flex;flex-wrap:wrap;gap:10px 20px;margin-bottom:16px}.small{font-size:11px;color:#536b7a}.count{font-variant-numeric:tabular-nums}.filter-form{display:flex;flex-wrap:wrap;gap:12px;align-items:center}.filter-form select,.filter-form button,.developer-form button{font:inherit;padding:7px 10px;border:1px solid #dce4ea;border-radius:6px;background:white;color:#176c91;cursor:pointer}.developer-form{margin:8px 0 18px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}.developer-mark{color:#a25b12;font-weight:600}.export-form{display:flex;align-items:end;flex-wrap:wrap;gap:12px}.export-form label{display:flex;flex-direction:column;gap:5px;color:#526979;font-size:12px}.export-form input,.export-form button{font:inherit;padding:8px 12px;border:1px solid #dce4ea;border-radius:6px}.export-form button{background:#176c91;color:white;border-color:#176c91;cursor:pointer;font-size:14px;font-weight:600}.export-form button:hover{background:#125572}.visit-count{white-space:nowrap}.visit-count strong{color:#176c91}.visit-nav{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.visit-nav a,.visit-nav .current{display:inline-flex;flex-direction:column;gap:3px;padding:8px 12px;border:1px solid #dce4ea;border-radius:6px;text-align:center;text-decoration:none;white-space:nowrap}.visit-nav a:hover,.visit-nav a:focus-visible{background:#e1eff5}.visit-nav .current{background:#142b3a;color:white;border-color:#142b3a}.visit-nav .visit-date{font-size:12px}@media(max-width:650px){main{padding:0 10px;margin:15px auto}.panel{padding:12px}.stats{gap:6px}.stat{padding:10px}.stat b{font-size:23px}header{padding:13px}header strong{font-size:16px}h1{font-size:21px}th,td{padding:9px 6px}.tablewrap table{min-width:600px}}

/* Match the public site's shared header container: 1200px / 18px side margins. */
header{display:block;padding:0}
.trace-header-inner{box-sizing:border-box;width:calc(100% - 36px);max-width:1200px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:60px;padding:10px 0;flex-wrap:wrap}
.trace-header-inner .langs{display:flex;gap:4px;align-items:center;margin-left:auto;white-space:nowrap}
.trace-header-inner .langs a{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:7px 11px;border-radius:5px;border:1px solid #748995;color:#fff;text-decoration:none;font-size:14px;font-weight:600;line-height:1.3}
.trace-header-inner .langs a[aria-current="true"]{background:#e6f1f4;color:#142b3a;border-color:#e6f1f4}
.trace-header-inner .langs a:not([aria-current="true"]):hover{background:#314b5d}
.trace-header-inner .langs a:focus-visible{outline:2px solid #b5e4f4;outline-offset:2px}
@media(max-width:650px){.trace-header-inner{min-height:52px;gap:6px 10px;padding:9px 0}.trace-header-inner .langs a{min-height:34px;padding:6px 8px;font-size:13px}.trace-header-inner h1{font-size:18px}.trace-header-inner small{order:3;flex-basis:100%}}

/* Session detail page master, scoped to the detail UI. */
.pm-column-heading{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.pm-column-heading #pm-open{padding:3px 7px;font-size:11px;line-height:1.3;white-space:nowrap;font-weight:400}
.pm-button{font:inherit;padding:8px 12px;border:1px solid #176c91;border-radius:6px;background:#fff;color:#176c91;cursor:pointer}
.pm-button.primary{background:#176c91;color:#fff}
.pm-dialog{border:1px solid #dce4ea;border-radius:12px;width:min(1100px,calc(100% - 24px));max-height:90vh;padding:18px;color:#172938}
.pm-dialog::backdrop{background:rgba(20,43,58,.55)}
.pm-dialog h2{margin:0}.pm-dialog .tablewrap{max-height:60vh;overflow:auto}.pm-table{min-width:830px}
.pm-table th{position:sticky;top:0;z-index:1}.pm-table td{padding:5px}
.pm-table input{font:inherit;width:100%;padding:7px;border:1px solid #dce4ea;border-radius:4px}
.pm-table .pm-code{min-width:120px}.pm-table .pm-pattern{min-width:250px;font-family:monospace}
.pm-table .pm-name{min-width:155px}.pm-row-controls{white-space:nowrap}
.pm-row-controls button{font:inherit;border:1px solid #dce4ea;background:white;border-radius:4px;padding:5px 7px;cursor:pointer}
.pm-toolbar{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin:12px 0 0}
.pm-toolbar .actions{display:flex;gap:8px;flex-wrap:wrap}
.pm-toolbar .pm-button{text-decoration:none;display:inline-flex;align-items:center;justify-content:center}
td.page-name{min-width:145px;overflow-wrap:anywhere;font-weight:600}
td.page-url{min-width:180px;max-width:300px;overflow-wrap:anywhere;font-size:11px;color:#536b7a}
@media(max-width:650px){.pm-dialog{padding:10px}.pm-dialog .tablewrap{max-height:55vh}}
</style></head><body><header><div class="trace-header-inner"><a href="./"><strong>ADDEVA TRACE</strong></a><small><?=h(tr('アクセス・行動分析'))?></small><nav class="langs" aria-label="Language"><?php foreach(['ja'=>'日本語','vi'=>'Tiếng Việt'] as $lc=>$ln):?><a href="<?=h('?'.http_build_query(array_filter(['day'=>$day,'session'=>$sid,'review'=>$reviewDeveloper?'1':'','source'=>$sourceFilter,'test'=>$includeTest?'1':'','lang'=>$lc])))?>" <?=$traceLang===$lc?'aria-current="true"':''?>><?=h($ln)?></a><?php endforeach;?></nav></div></header><main>

<div class="crumb"><a href="<?=h(url())?>"><?=h(tr('直近30日'))?></a><?php if($day!==''):?>　/　<a href="<?=h(url(['day'=>$day]))?>"><?=h($day)?></a><?php endif;?><?php if($sid!==''):?>　/　<?=h(tr('セッション詳細'))?><?php endif;?></div>
<?php if($sid===''):?>
<div class="panel"><form method="get" class="filter-form">
<?php if($day!==''):?><input type="hidden" name="day" value="<?=h($day)?>"><?php endif;?>
<?php if($includeTest):?><input type="hidden" name="test" value="1"><?php endif;?>
<label><?=h(tr('流入元'))?> <select name="source"><option value=""><?=h(tr('すべて'))?></option>
<?php foreach($sourceOptions as $value=>$label):?><option value="<?=h($value)?>" <?=$sourceFilter===$value?'selected':''?>><?=h(tr($label))?></option><?php endforeach;?>
</select></label>
<label><?=h(tr('開発者アクセス'))?> <select name="developer"><option value="0" <?=!$includeDeveloper?'selected':''?>><?=h(tr('除外する'))?></option><option value="1" <?=$includeDeveloper?'selected':''?>><?=h(tr('含める（この画面のみ）'))?></option></select></label>
<button type="submit"><?=h(tr('適用'))?></button><a href="<?=h($day===''?'./':'?'.http_build_query(['day'=>$day]))?>"><?=h(tr('初期設定に戻す'))?></a>
</form><?php if($includeDeveloper):?><p class="sub developer-mark"><?=h(tr('開発者アクセスを一時表示中。別の画面へ移動すると除外に戻ります。CSVには含まれません。'))?></p><?php endif;?></div>
<?php endif;?>
<?php if($day===''):?><h1><?=h(tr('直近30日間のアクセス'))?></h1><p class="sub"><?=h(tr('ベトナム時間（UTC+7）・今日を含む30日間　｜　日付または棒グラフをクリックして詳細を表示'))?></p><div class="panel"><h2><?=h(tr('日別 PV・UU'))?></h2><div class="legend"><span><i class="key pv"></i><?=h(tr('アクセス数（PV）'))?></span><span><i class="key uu"></i><?=h(tr('ユニーク数（UU）'))?></span></div><div class="chartscroll" id="daily-chart-scroll"><div class="chart"><?php foreach($days as $date=>$v):?><a class="barlink" href="<?=h(url(['day'=>$date]))?>" aria-label="<?=h($date.' PV '.$v['pv'].' UU '.$v['uu'])?>" title="<?=h($date.'｜PV '.$v['pv'].'｜UU '.$v['uu'])?>"><span class="bars"><i class="bar pv" style="height:<?=h(round($v['pv']/$max*100,2))?>%"></i><i class="bar uu" style="height:<?=h(round($v['uu']/$max*100,2))?>%"></i></span><span class="dlabel <?=$date===$today->format('Y-m-d')?'today':''?>"><?=h(substr($date,5))?></span></a><?php endforeach;?></div></div><p class="sub"><?=h(tr('目盛上限'))?> <?=h($max)?> <?=h(tr('件。スマートフォンでは横スクロールできます。'))?></p></div>
<section class="panel"><h2><?=h(tr('行動履歴 CSVダウンロード'))?></h2>
<form method="get" class="export-form">
<input type="hidden" name="export" value="csv">
<?php if($sourceFilter!==''):?><input type="hidden" name="source" value="<?=h($sourceFilter)?>"><?php endif;?>
<?php if($includeTest):?><input type="hidden" name="test" value="1"><?php endif;?>
<label><?=h(tr('開始日'))?><input type="date" name="from" required max="<?=h($today->format('Y-m-d'))?>" value="<?=h($today->format('Y-m-d'))?>"></label>
<label><?=h(tr('終了日'))?><input type="date" name="to" required max="<?=h($today->format('Y-m-d'))?>" value="<?=h($today->format('Y-m-d'))?>"></label>
<button type="submit"><?=h(tr('CSVダウンロード'))?></button>
</form>
<p class="sub"><?=h(tr('指定期間内の全セッション・全記録イベントを1ファイルで出力。最大7日間（両日含む）、ベトナム時間。訪問回数・匿名訪問者ID・ページIDを含みます。'))?> <?=h(tr($includeTest?'計測テストを含む。':'計測テストは除外。'))?> <?=h(tr('開発者アクセスは常に除外。'))?> <?=h(tr('流入元：'))?> <?=h(tr($sourceFilter===''?'すべて':$sourceOptions[$sourceFilter]))?></p>
</section>
<?php elseif($sid===''):?><h1><?=h($day)?><?=h(tr(' のアクセス'))?></h1><div class="stats"><?php foreach(['pv'=>'アクセス数（PV）','uu'=>'ユニーク数（UU）','sessions'=>'セッション数'] as $k=>$label):?><div class="stat"><?=h(tr($label))?><b class="count"><?=number_format($days[$day][$k])?></b></div><?php endforeach;?></div><div class="panel"><h2><?=h(tr('セッション一覧'))?> <span class="pill"><?=count($sessions)?> <?=h(tr('件'))?></span></h2><div class="tablewrap"><table><thead><tr><th><?=h(tr('訪問時刻'))?></th><th><?=h(tr('訪問回数'))?></th><th><?=h(tr('流入元'))?></th><th><?=h(tr('端末 / ブラウザ'))?></th><th>PV</th><th><?=h(tr('Amazon遷移'))?></th><th><?=h(tr('問い合わせ送信成功'))?></th><th><?=h(tr('詳細'))?></th></tr></thead><tbody><?php foreach($sessions as $s):?><tr><td><a href="<?=h(url(['day'=>$day,'session'=>$s['session_id']]+((int)$s['is_developer']===1?['review'=>'1']:[])))?>"><?=h(trace_clock((int)$s['first']))?></a></td><td class="visit-count"><?php $n=$visitNumbers[$s['session_id']]??null;?><?php if($n!==null&&$n>1):?><strong><?=h(trace_visit_label($n))?></strong><?php elseif($n===1):?><?=h(trace_visit_label(1))?><?php else:?>—<?php endif;?></td><td><?=h(src($s['source']))?><?php if((int)$s['is_developer']===1):?><br><span class="developer-mark"><?=h(tr('開発者'))?></span><?php endif;?></td><td><?=h($s['device'].' / '.$s['browser'])?></td><td><?=h($s['pv'])?></td><td><?=h($s['amazon_clicks'])?></td><td><?=h($s['contact_successes'])?></td><td><a href="<?=h(url(['day'=>$day,'session'=>$s['session_id']]+((int)$s['is_developer']===1?['review'=>'1']:[])))?>"><?=h(tr('履歴を見る ›'))?></a></td></tr><?php endforeach;?><?php if(!$sessions):?><tr><td colspan="8" class="empty"><?=h(tr('記録されたセッションはありません。'))?></td></tr><?php endif;?></tbody></table></div><p class="sub"><?=h(tr('訪問回数は直近30日間の同じブラウザ識別子における訪問順です。'))?></p></div>
<?php else:?><h1><?=h(tr('セッション詳細'))?></h1>
<?php if(!$pageMasterReady):?><p class="sub"><?=h(pm_text('ページ名マスターを読み込めませんでした。URLを表示しています。','Không thể đọc danh mục tên trang. Đang hiển thị URL.'))?></p><?php endif;?>
<?php if($pageMasterReady):?>
<dialog id="pm-dialog" class="pm-dialog" aria-labelledby="pm-heading">
<h2 id="pm-heading"><?=h(pm_text('ページ名管理','Quản lý tên trang'))?></h2>
<p class="sub"><?=h(pm_text('上から順に照合し、最初の一致を採用します。追加・編集・削除・順序変更を行い、一括保存してください。CSVは保存済みの全件を出力します。','Đối chiếu từ trên xuống và dùng kết quả khớp đầu tiên. Thêm, sửa, xóa hoặc đổi thứ tự rồi lưu tất cả. CSV xuất toàn bộ dữ liệu đã lưu.'))?></p>
<form method="post" id="pm-form" action="<?=h('?'.http_build_query($detailParams))?>">
<input type="hidden" name="action" value="page_master">
<input type="hidden" name="csrf" value="<?=h(pm_token($sid,$config))?>">
<input type="hidden" name="revision" value="<?=h(pm_revision($pageMaster))?>">
<div class="tablewrap"><table class="pm-table"><thead><tr>
<th><?=h(pm_text('識別コード','Mã trang'))?></th><th><?=h(pm_text('URL正規表現','Biểu thức URL'))?></th><th>日本語</th><th>Tiếng Việt</th><th><?=h(pm_text('操作','Thao tác'))?></th>
</tr></thead><tbody id="pm-rows">
<?php foreach($pageMaster as $i=>$row):?><tr>
<?php foreach(['page_code'=>['pm-code',64],'url_pattern'=>['pm-pattern',500],'name_ja'=>['pm-name',300],'name_vi'=>['pm-name',300]] as $key=>[$class,$maxLength]):?>
<td><input class="<?=h($class)?>" name="rows[<?=$i?>][<?=h($key)?>]" value="<?=h($row[$key])?>" maxlength="<?=$maxLength?>" aria-label="<?=h($key)?>" required></td>
<?php endforeach;?>
<td class="pm-row-controls"><button type="button" data-move="up" aria-label="<?=h(pm_text('上へ','Lên'))?>">↑</button> <button type="button" data-move="down" aria-label="<?=h(pm_text('下へ','Xuống'))?>">↓</button> <button type="button" data-move="delete" aria-label="<?=h(pm_text('削除','Xóa'))?>">×</button></td>
</tr><?php endforeach;?>
</tbody></table></div>
<template id="pm-template"><tr>
<?php foreach(['page_code'=>['pm-code',64],'url_pattern'=>['pm-pattern',500],'name_ja'=>['pm-name',300],'name_vi'=>['pm-name',300]] as $key=>[$class,$maxLength]):?>
<td><input class="<?=h($class)?>" data-field="<?=h($key)?>" maxlength="<?=$maxLength?>" aria-label="<?=h($key)?>" required></td>
<?php endforeach;?>
<td class="pm-row-controls"><button type="button" data-move="up" aria-label="<?=h(pm_text('上へ','Lên'))?>">↑</button> <button type="button" data-move="down" aria-label="<?=h(pm_text('下へ','Xuống'))?>">↓</button> <button type="button" data-move="delete" aria-label="<?=h(pm_text('削除','Xóa'))?>">×</button></td>
</tr></template>
<input type="hidden" name="complete" value="1">
<div class="pm-toolbar"><div class="actions"><button type="button" id="pm-add" class="pm-button">＋ <?=h(pm_text('行を追加','Thêm dòng'))?></button><a class="pm-button" href="<?=h('?'.http_build_query(['export'=>'page_master_csv']))?>" title="<?=h(pm_text('保存済みのマスター全件を出力します。未保存の編集は含まれません。','Xuất toàn bộ danh mục đã lưu, không bao gồm thay đổi chưa lưu.'))?>"><?=h(pm_text('CSVダウンロード','Tải CSV'))?></a></div><div class="actions"><button type="button" id="pm-cancel" class="pm-button"><?=h(pm_text('キャンセル','Hủy'))?></button><button type="submit" class="pm-button primary"><?=h(pm_text('一括保存','Lưu tất cả'))?></button></div></div>
</form></dialog>
<?php endif;?><p class="sub">ID: <?=h($sid)?>　｜　<?=h(tr('直近30日間の同一セッションの行動'))?></p><div class="panel"><div class="summary"><span><?=h(tr('開始：'))?><b><?=h(trace_clock((int)$selected['first']))?></b></span><span title="<?=h(tr('記録された各ページの表示時間の合計'))?>"><?=h(tr('合計滞在時間：'))?><b><?=h(totalTimeLabel($totalVisibleSeconds))?></b></span><span><?=h(tr('流入元：'))?><b><?=h(src($selected['source']))?></b></span><span><?=h(tr('端末：'))?><b><?=h($selected['device'].' / '.$selected['browser'])?></b></span></div>
<form method="post" action="<?=h(url(['day'=>$day,'session'=>$sid]))?>" class="developer-form">
<input type="hidden" name="action" value="developer">
<input type="hidden" name="csrf" value="<?=h(developer_token($sid,$config))?>">
<input type="hidden" name="value" value="<?=(int)$selected['is_developer']===1?'0':'1'?>">
<?php if((int)$selected['is_developer']===1):?><span class="developer-mark"><?=h(tr('開発者アクセス'))?></span><button type="submit"><?=h(tr('開発者アクセス除外をキャンセル'))?></button><?php else:?><button type="submit"><?=h(tr('開発者アクセスとして除外する'))?></button><?php endif;?>
</form><h2><?=h(tr('行動履歴'))?></h2><div class="tablewrap"><table><thead><tr><th><?=h(tr('時刻'))?></th><th><div class="pm-column-heading"><span><?=h(pm_text('ページ名','Tên trang'))?></span><?php if($pageMasterReady):?><button type="button" id="pm-open" class="pm-button"><?=h(pm_text('ページ名管理','Quản lý tên trang'))?></button><?php endif;?></div></th><th><?=h(tr('表示時間'))?></th><th><?=h(tr('イベント'))?></th><th><?=h(tr('商品 / バリエーション'))?></th><th>URL</th></tr></thead><tbody><?php foreach($events as $e): $pageName=pm_name($e['path'],$pageMaster);?><tr><td class="num"><?=h(date('m/d H:i:s',intdiv((int)$e['occurred'],1000)))?></td><td class="page-name"><?=h($pageName??$e['path'])?></td><td class="num"><?=h(timeLabel($e['seconds']===null?null:(int)$e['seconds']))?></td><td class="<?=$e['kind']==='contact_success'?'contact_success':($e['kind']==='page_view'?'':'event')?>"><?=h(tr(trace_label($e['kind'])))?></td><td><?php $firstItem=true;foreach(($e['viewed_items']??[$e]) as $item):?><?php if(!$firstItem):?><br><?php endif;$firstItem=false;?><?=h($item['product']?:'—')?><?php if($item['variation']):?><br><span class="small">ID: <?=h($item['variation'])?></span><?php endif;?><?php if($e['kind']!=='view_item'&&$item['quantity']):?><br><span class="small"><?=h(tr('数量'))?> <?=h($item['quantity'])?></span><?php endif;?><?php endforeach;?></td><td class="page-url"><?php if($pageName!==null&&pm_public_link($e['path'])):?><a href="<?=h('https://addeva.jp'.$e['path'])?>" target="_blank" rel="noopener noreferrer"><?=h($e['path'])?></a><?php else:?><?=h($e['path'])?><?php endif;?></td></tr><?php endforeach;?></tbody></table></div><p class="sub"><?=h(tr('表示時間はブラウザの可視時間の計測値。最終送信が失敗した場合は短く表示されることがあります。'))?></p></div>
<?php if(count($relatedSessions)>1):?>
<section class="panel" aria-label="<?=h(tr('同じブラウザの訪問履歴'))?>">
<h2><?=h(tr('訪問履歴'))?> <span class="pill"><?=count($relatedSessions)?> <?=h(tr('回'))?></span></h2>
<nav class="visit-nav" aria-label="<?=h(tr('訪問セッション'))?>">
<?php foreach($relatedSessions as $i=>$visit): $stamp=intdiv((int)$visit['first'],1000); $label=trace_visit_label($i+1); $dateLabel=date('m/d H:i',$stamp);?>
<?php if($visit['session_id']===$sid):?>
<span class="current" aria-current="page"><b><?=h($label)?></b><span class="visit-date"><?=h($dateLabel)?><?=h(tr('（表示中）'))?></span></span>
<?php else:?>
<a href="<?=h(url(['day'=>date('Y-m-d',$stamp),'session'=>$visit['session_id'],'source'=>'']))?>"><b><?=h($label)?></b><span class="visit-date"><?=h($dateLabel)?></span></a>
<?php endif;?>
<?php endforeach;?>
</nav>
<p class="sub"><?=h(tr('直近30日間・同じブラウザ識別子の訪問。古い訪問から順に表示します。'))?></p>
</section>
<?php endif;?>
<a class="back" href="<?=h(url(['day'=>$day]))?>"><?=h(tr('‹ セッション一覧に戻る'))?></a><?php endif;?>
<p class="sub"><?=h(tr('UUは匿名ブラウザIDの日別ユニーク数（実人数ではありません）。本番サイトの実データのみ（計測許可済みブラウザ）。計測テストは通常除外。'))?><a href="<?=h('?'.http_build_query(array_filter(['day'=>$day,'session'=>$sid,'test'=>$includeTest?'':'1','review'=>$reviewDeveloper?'1':'','source'=>$sourceFilter])))?>"><?=h(tr($includeTest?'テストを除外':'テストを含める'))?></a></p></main>
<?php if($day===''):?>
<script nonce="<?=h($chartNonce)?>">
(function(){
    const chart=document.getElementById('daily-chart-scroll');
    if(!chart)return;
    function latest(){chart.scrollLeft=chart.scrollWidth;}
    latest();
    window.addEventListener('pageshow',function(e){
        if(!e.persisted)requestAnimationFrame(function(){requestAnimationFrame(latest);});
    },{once:true});
})();
</script>
<?php endif;?>
<?php if($includeDeveloper):?>
<script nonce="<?=h($chartNonce)?>">
(function(){
    // Strip the temporary inclusion from history so reload/back normally returns clean data.
    const clean=new URL(window.location.href);
    clean.searchParams.delete('developer');
    history.replaceState(history.state,'',clean.href);
    window.addEventListener('pageshow',function(e){
        if(e.persisted)window.location.replace(clean.href);
    });
})();
</script>
<?php endif;?>

<?php if($sid!==''&&$pageMasterReady):?>
<script nonce="<?=h($chartNonce)?>">
(function(){
    const dialog=document.getElementById('pm-dialog'),form=document.getElementById('pm-form');
    const rows=document.getElementById('pm-rows'),template=document.getElementById('pm-template');
    const add=document.getElementById('pm-add'),initial=rows.innerHTML;
    let next=rows.children.length;
    function updateAdd(){add.disabled=rows.children.length>=200;}
    function reset(){rows.innerHTML=initial;next=rows.children.length;updateAdd();}
    document.getElementById('pm-open').addEventListener('click',function(){reset();dialog.showModal();});
    document.getElementById('pm-cancel').addEventListener('click',function(){dialog.close();});
    add.addEventListener('click',function(){
        if(rows.children.length>=200)return;
        const tr=template.content.firstElementChild.cloneNode(true);
        tr.querySelectorAll('input').forEach(input=>{input.name='rows['+next+']['+input.dataset.field+']';});
        next++;rows.appendChild(tr);updateAdd();tr.querySelector('input').focus();
    });
    rows.addEventListener('click',function(e){
        const button=e.target.closest('button[data-move]');if(!button)return;
        const tr=button.closest('tr'),move=button.dataset.move;
        if(move==='up'&&tr.previousElementSibling)rows.insertBefore(tr,tr.previousElementSibling);
        else if(move==='down'&&tr.nextElementSibling)rows.insertBefore(tr.nextElementSibling,tr);
        else if(move==='delete'){tr.remove();updateAdd();}
    });
    form.addEventListener('submit',function(){
        // The DOM order determines priority, including moved and newly added rows.
        Array.from(rows.children).forEach((tr,i)=>tr.querySelectorAll('input').forEach(input=>{
            input.name=input.name.replace(/^rows\[\d+\]/,'rows['+i+']');
        }));
    });
})();
</script>
<?php endif;?>
</body></html>
