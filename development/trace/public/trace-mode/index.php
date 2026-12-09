<?php
declare(strict_types=1);
require '/opt/addeva-trace/private/common.php';
trace_headers();trace_require_host('addeva.jp');
require TRACE_PRIVATE.'/i18n.php';
require TRACE_PRIVATE.'/developer-mode.php';
$config=trace_config();$traceLang=trace_language('/trace-mode/');trace_mode_auth($config);
$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','POST'],true)){http_response_code(405);exit;}
if($method==='POST'){
    $origin=$_SERVER['HTTP_ORIGIN']??'';$site=$_SERVER['HTTP_SEC_FETCH_SITE']??'';
    $value=$_POST['value']??null;$csrf=$_POST['csrf']??null;
    if(!in_array($value,['0','1'],true)||!is_string($csrf)||!hash_equals(trace_mode_csrf($config),$csrf)||
       !in_array($origin,['','null','https://addeva.jp'],true)||!in_array($site,['','same-origin'],true)){
        http_response_code(403);exit(tr('Invalid request'));
    }
    $token=$value==='1'?trace_mode_issue($config):'';
    $expires=$value==='1'?time()+31536000:time()-3600;
    if(!trace_mode_cookie(TRACE_MODE_COOKIE,'/trace-collect/',$token,$expires)||
       !trace_mode_cookie(TRACE_MODE_STATUS,'/trace-mode/',$token,$expires)){
        http_response_code(503);exit(tr('設定の更新に失敗しました。'));
    }
    header('Location: /trace-mode/?changed=1',true,303);exit;
}
$token=$_COOKIE[TRACE_MODE_STATUS]??null;
$enabled=trace_mode_valid($token,$config);
$generation=$enabled?explode('.',$token)[1]:'off';
$changed=($_GET['changed']??'')==='1';
$nonce=base64_encode(random_bytes(18));
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'nonce-".$nonce."'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
function mh(string $v):string{return trace_e($v);}
?><!doctype html><html lang="<?=mh($traceLang)?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ADDEVA TRACE MODE</title><style>
*{box-sizing:border-box}body{margin:0;background:#f2f5f8;color:#172938;font:15px system-ui,-apple-system,sans-serif}header{background:#142b3a;color:#fff;padding:18px 5%;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}header a{color:#fff}main{max-width:560px;margin:32px auto;padding:0 16px}.panel{background:white;border:1px solid #dce4ea;border-radius:12px;padding:24px}h1{font-size:22px;margin:0}h2{font-size:20px}p{line-height:1.65}.status{display:flex;justify-content:space-between;align-items:center}.on,.off{font-weight:bold;padding:6px 14px;border-radius:6px}.on{background:#d9f0e2;color:#126239}.off{background:#e8edf1;color:#526979}button,.open{display:block;width:100%;padding:14px;margin:14px 0;border-radius:7px;text-align:center;font:inherit;font-weight:600;border:1px solid #176c91;text-decoration:none;cursor:pointer;background:#176c91;color:white}.open{background:white;color:#176c91}.open[aria-disabled="true"]{pointer-events:none;opacity:.5}.sub{font-size:13px;color:#526979}.error{color:#a25b12}nav{display:flex;gap:12px}

/* Align header contents with the mode panel: main 560px minus 32px padding. */
header{display:block;padding:0}
.trace-header-inner{box-sizing:border-box;width:calc(100% - 32px);max-width:528px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:60px;padding:10px 0;flex-wrap:wrap}
.trace-header-inner .langs{display:flex;gap:4px;align-items:center;margin-left:auto;white-space:nowrap}
.trace-header-inner .langs a{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:7px 11px;border-radius:5px;border:1px solid #748995;color:#fff;text-decoration:none;font-size:14px;font-weight:600;line-height:1.3}
.trace-header-inner .langs a[aria-current="true"]{background:#e6f1f4;color:#142b3a;border-color:#e6f1f4}
.trace-header-inner .langs a:not([aria-current="true"]):hover{background:#314b5d}
.trace-header-inner .langs a:focus-visible{outline:2px solid #b5e4f4;outline-offset:2px}
@media(max-width:650px){.trace-header-inner{min-height:52px;gap:6px 10px;padding:9px 0}.trace-header-inner .langs a{min-height:34px;padding:6px 8px;font-size:13px}.trace-header-inner h1{font-size:18px}.trace-header-inner small{order:3;flex-basis:100%}}
</style></head><body><header><div class="trace-header-inner"><h1>ADDEVA TRACE MODE</h1><nav class="langs" aria-label="Language"><a href="?lang=ja" <?=$traceLang==='ja'?'aria-current="true"':''?>>日本語</a><a href="?lang=vi" <?=$traceLang==='vi'?'aria-current="true"':''?>>Tiếng Việt</a></nav></div></header><main><section class="panel">
<div class="status"><h2><?=mh(tr('開発者モード'))?></h2><span class="<?=$enabled?'on':'off'?>"><?=$enabled?'ON':'OFF'?></span></div>
<p><?=mh(tr($enabled?'このブラウザの新規セッションは通常集計・CSVから除外されます。':'このブラウザの新規セッションは通常どおり集計されます。'))?></p>
<?php if($changed):?><p><?=mh(tr('設定を更新しました。'))?></p><?php endif;?>
<form method="post" action="/trace-mode/"><input type="hidden" name="csrf" value="<?=mh(trace_mode_csrf($config))?>"><input type="hidden" name="value" value="<?=$enabled?'0':'1'?>"><button type="submit"><?=mh(tr($enabled?'開発者モードをOFFにする':'開発者モードをONにする'))?></button></form>
<a id="open-site" class="open" href="https://addeva.jp/" target="_blank" rel="noopener noreferrer" aria-disabled="true" tabindex="-1"><?=mh(tr('addeva.jp を開く ↗'))?></a>
<a class="open" href="https://dev.addeva.jp/" target="_blank" rel="noopener noreferrer"><?=mh(tr('dev.addeva.jp を開く ↗'))?></a>
<a class="open" href="https://dev.addeva.jp/trace/" target="_blank" rel="noopener noreferrer"><?=mh(tr('アクセス解析を開く ↗'))?></a><p class="sub"><?=mh(tr('新しいタブで開きます。'))?></p>
<p id="check-status" class="sub" role="status"><?=mh(tr('計測スクリプトを確認しています。'))?></p>
<p class="sub"><?=mh(tr('設定はこのブラウザだけに適用されます。既に開いているページは再読み込みしてください。'))?></p>
</section></main>
<script nonce="<?=mh($nonce)?>">
(async function(){
    const link=document.getElementById('open-site'), status=document.getElementById('check-status');
    const generation=<?=json_encode($generation,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
    try{
        const key='addeva_trace_mode_generation_v1';
        const previous=localStorage.getItem(key);
        if(previous!==generation&&(previous!==null||generation!=='off'||<?= $changed?'true':'false' ?>)){
            const identity=JSON.parse(localStorage.getItem('addeva_trace_v1')||'null');
            if(identity&&identity.visitor){
                identity.session=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('');
                identity.last=0;
                localStorage.setItem('addeva_trace_v1',JSON.stringify(identity));
            }
        }
        localStorage.setItem(key,generation);
    }catch(e){
        status.textContent=<?=json_encode(tr('ブラウザの保存機能を利用できません。'),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;status.classList.add('error');return;
    }
    try{
        const r=await fetch('/trace-collect/tracking.js?v=2',{cache:'reload',credentials:'omit'});
        if(!r.ok||!(await r.text()).includes('ADDEVA TRACE v5'))throw Error('tracker');
        link.removeAttribute('aria-disabled');link.removeAttribute('tabindex');status.textContent='';
    }catch(e){
        status.textContent=<?=json_encode(tr('計測スクリプトを確認できません。再読み込みしてからサイトを開いてください。'),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;status.classList.add('error');
    }
    if(location.search.includes('changed=1'))history.replaceState(null,'','/trace-mode/');
})();
</script></body></html>
