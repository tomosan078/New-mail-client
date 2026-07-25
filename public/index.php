<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/App.php';
$configFile = dirname(__DIR__) . '/config.php';
$config = is_file($configFile) ? require $configFile : require dirname(__DIR__) . '/config.example.php';
date_default_timezone_set($config['timezone'] ?? 'Asia/Tokyo');
session_name($config['session_name'] ?? 'coremail_session');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Lax']); session_start();
$store = new Store($config['data_file']); $db = $store->read(); $da = new DirectAdmin($config['directadmin']);
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action !== '') {
    try {
        if ($action === 'setup') {
            require_csrf(); if ($db['admin']) throw new RuntimeException('初期設定は完了しています');
            $name = trim((string)$_POST['name']); $password = (string)$_POST['password'];
            if ($name === '' || strlen($password) < 10) throw new InvalidArgumentException('名前と10文字以上のパスワードを入力してください');
            $db['admin']=['name'=>$name,'password'=>password_hash($password,PASSWORD_DEFAULT)]; $store->write($db); $_SESSION['auth']=true;
            json_response(['ok'=>true]);
        }
        if ($action === 'login') {
            require_csrf(); if (!$db['admin'] || !password_verify((string)$_POST['password'], $db['admin']['password'])) throw new RuntimeException('パスワードが正しくありません');
            session_regenerate_id(true); $_SESSION['auth']=true; json_response(['ok'=>true]);
        }
        if ($action === 'logout') { require_csrf(); session_destroy(); json_response(['ok'=>true]); }
        if (empty($_SESSION['auth'])) json_response(['ok'=>false,'message'=>'ログインしてください'],401);
        if ($action === 'account_save') {
            require_csrf(); $user=clean_user(trim((string)$_POST['user'])); $password=(string)$_POST['password']; $quota=max(1,(int)$_POST['quota']);
            $existing=array_key_exists($user,$db['accounts']);
            if (!$existing && strlen($password)<8) throw new InvalidArgumentException('メールパスワードは8文字以上にしてください');
            $result=$existing ? $da->update($user,$password,$quota) : $da->create($user,$password,$quota); if (!$result['ok']) throw new RuntimeException($result['message']);
            $db['accounts'][$user]=['user'=>$user,'email'=>$user.'@'.$config['directadmin']['domain'],'quota'=>$quota,'created'=>$db['accounts'][$user]['created']??date('Y-m-d'),'password'=>$password!==''?seal($password,$config['app_key']):($db['accounts'][$user]['password']??'')];
            $store->write($db); json_response(['ok'=>true,'message'=>$result['message']]);
        }
        if ($action === 'account_delete') {
            require_csrf(); $user=clean_user((string)$_POST['user']); $result=$da->delete($user); if(!$result['ok']) throw new RuntimeException($result['message']); unset($db['accounts'][$user]); $store->write($db); json_response(['ok'=>true]);
        }
        if ($action === 'messages') {
            $user=clean_user((string)$_GET['user']); $account=$db['accounts'][$user]??throw new RuntimeException('アカウントがありません');
            if (!function_exists('imap_open')) json_response(['ok'=>true,'messages'=>[],'notice'=>'サーバーの PHP IMAP 拡張を有効にすると受信メールを表示できます']);
            $box='{'.$config['mail']['imap_host'].':'.$config['mail']['imap_port'].$config['mail']['imap_flags'].'}INBOX'; $imap=@imap_open($box,$account['email'],unseal($account['password'],$config['app_key']));
            if(!$imap) throw new RuntimeException('メールサーバーに接続できません'); $count=imap_num_msg($imap); $messages=[];
            for($i=$count;$i>max(0,$count-30);$i--){$h=imap_headerinfo($imap,$i);$messages[]=['id'=>$i,'subject'=>mb_decode_mimeheader($h->subject??'(件名なし)'),'from'=>mb_decode_mimeheader($h->fromaddress??''),'date'=>date('Y/m/d H:i',strtotime($h->date??'now')),'unread'=>($h->Unseen??'')==='U'];} imap_close($imap); json_response(['ok'=>true,'messages'=>$messages]);
        }
        if ($action === 'send') {
            require_csrf(); $user=clean_user((string)$_POST['user']); $account=$db['accounts'][$user]??throw new RuntimeException('差出人アカウントがありません');
            $to=filter_var(trim((string)$_POST['to']),FILTER_VALIDATE_EMAIL); if(!$to) throw new InvalidArgumentException('正しい宛先を入力してください');
            $subject=trim(str_replace(["\r","\n"],' ',(string)$_POST['subject'])); $body=trim((string)$_POST['body']); if($subject===''||$body==='') throw new InvalidArgumentException('件名と本文を入力してください');
            $headers=['From: '.$account['email'],'Reply-To: '.$account['email'],'MIME-Version: 1.0','Content-Type: text/plain; charset=UTF-8'];
            if(!mail((string)$to,'=?UTF-8?B?'.base64_encode($subject).'?=',$body,implode("\r\n",$headers))) throw new RuntimeException('送信サーバーに受け付けられませんでした'); json_response(['ok'=>true,'message'=>'メールを送信しました']);
        }
    } catch(Throwable $e) { json_response(['ok'=>false,'message'=>$e->getMessage()],422); }
}
$logged=!empty($_SESSION['auth']); $needsSetup=!$db['admin']; $accounts=array_values($db['accounts']);
?><!doctype html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=htmlspecialchars($config['app_name'])?></title><link rel="stylesheet" href="assets/app.css"></head>
<body data-auth="<?=$logged?'1':'0'?>" data-setup="<?=$needsSetup?'1':'0'?>"><script>window.APP=<?=json_encode(['csrf'=>csrf(),'accounts'=>$accounts,'domain'=>$config['directadmin']['domain'],'admin'=>$db['admin']['name']??''],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG)?></script>
<?php if(!$logged): ?><main class="auth"><section class="brand-panel"><div class="logo">C</div><p class="eyebrow">CORESERVER V2 READY</p><h1>メール運用を、<br><em>ひとつの場所で。</em></h1><p>アカウント作成から毎日のメール管理まで。サーバーに置くだけの、軽快なワークスペース。</p><div class="features"><span>● DirectAdmin連携</span><span>● IMAP / SMTP</span><span>● モバイル対応</span></div></section><section class="login-panel"><form id="authForm"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="action" value="<?=$needsSetup?'setup':'login'?>"><p class="eyebrow"><?=$needsSetup?'WELCOME':'WELCOME BACK'?></p><h2><?=$needsSetup?'管理者を作成':'おかえりなさい'?></h2><p class="muted"><?=$needsSetup?'最初に、この画面を管理するユーザーを設定します。':'管理画面へログインしてください。'?></p><?php if($needsSetup): ?><label>表示名<input name="name" required placeholder="例）メール管理者"></label><?php endif ?><label>管理パスワード<input type="password" name="password" minlength="10" required placeholder="10文字以上"></label><button class="primary">はじめる <span>→</span></button><p id="formError" class="error"></p></form></section></main>
<?php else: ?><div class="app"><aside><div class="side-brand"><div class="logo small">C</div><b>CoreMail</b></div><nav><button class="active" data-view="inbox">▰ <span>受信トレイ</span></button><button data-view="accounts">◎ <span>アカウント</span></button><button data-view="settings">⚙ <span>接続設定</span></button></nav><div class="side-bottom"><div class="avatar"><?=htmlspecialchars(mb_substr($db['admin']['name'],0,1))?></div><div><b><?=htmlspecialchars($db['admin']['name'])?></b><small>Administrator</small></div><button id="logout" title="ログアウト">↪</button></div></aside><main class="workspace"><header><div><p class="eyebrow">MAIL WORKSPACE</p><h1 id="pageTitle">受信トレイ</h1></div><button class="primary compact" id="compose">＋ 新規メール</button></header><section id="inbox" class="view active"><div class="toolbar"><select id="accountSelect"><?php foreach($accounts as $a):?><option value="<?=htmlspecialchars($a['user'])?>"><?=htmlspecialchars($a['email'])?></option><?php endforeach?></select><button id="refresh">↻ 更新</button><label class="search">⌕ <input id="search" placeholder="メールを検索"></label></div><div class="mail-list" id="mailList"><div class="empty"><div class="empty-icon">✉</div><h3>メールを読み込んでいます</h3><p>アカウントを選ぶと受信トレイが表示されます。</p></div></div></section><section id="accounts" class="view"><div class="section-head"><div><h2>メールアカウント</h2><p>作成・容量変更・削除をここからまとめて行えます。</p></div><button class="primary compact" id="addAccount">＋ アカウントを追加</button></div><div class="account-grid" id="accountGrid"></div></section><section id="settings" class="view"><div class="settings-card"><span class="status-dot"></span><div><p class="eyebrow">SERVER STATUS</p><h2><?=htmlspecialchars($config['directadmin']['domain'])?></h2><p>DirectAdmin API: <?=$da->enabled()?'接続モード':'ローカル管理モード'?> ／ IMAP <?=htmlspecialchars($config['mail']['imap_host'])?></p></div></div><div class="info-card"><h3>CORESERVER V2 接続ガイド</h3><ol><li><code>config.example.php</code> を <code>config.php</code> にコピー</li><li>DirectAdmin のログインキーとドメインを設定</li><li>PHP の IMAP / cURL 拡張を有効化して HTTPS でアクセス</li></ol></div></section></main></div>
<dialog id="accountDialog"><form id="accountForm"><div class="modal-head"><div><p class="eyebrow">MAIL ACCOUNT</p><h2>アカウントを追加</h2></div><button type="button" class="close">×</button></div><input type="hidden" name="action" value="account_save"><input type="hidden" name="csrf" value="<?=csrf()?>"><label>メールアドレス<div class="email-input"><input name="user" required pattern="[A-Za-z0-9._-]+" placeholder="info"><span>@<?=htmlspecialchars($config['directadmin']['domain'])?></span></div></label><label>パスワード<input type="password" name="password" minlength="8" placeholder="8文字以上"></label><label>容量（MB）<input type="number" name="quota" value="1000" min="1" required></label><button class="primary">保存する</button><p class="error"></p></form></dialog><dialog id="composeDialog"><form id="composeForm"><input type="hidden" name="action" value="send"><input type="hidden" name="csrf" value="<?=csrf()?>"><div class="modal-head"><h2>新規メール</h2><button type="button" class="close">×</button></div><label>差出人<select name="user"><?php foreach($accounts as $a):?><option value="<?=htmlspecialchars($a['user'])?>"><?=htmlspecialchars($a['email'])?></option><?php endforeach?></select></label><label>宛先<input name="to" type="email" required placeholder="recipient@example.com"></label><label>件名<input name="subject" required placeholder="件名を入力"></label><label>本文<textarea name="body" required rows="9" placeholder="メッセージを入力..."></textarea></label><button class="primary">送信する →</button><p class="error"></p></form></dialog><?php endif ?><div id="toast"></div><script src="assets/app.js"></script></body></html>
