<?php
declare(strict_types=1);
require_once __DIR__.'/../config/session.php';
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/state.php';
require_once __DIR__.'/mutations.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function output(array $x,int $status=200): void {http_response_code($status);echo json_encode($x,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
try{
    if($_SERVER['REQUEST_METHOD']!=='POST')output(['error'=>'POST required.'],405);
    if(stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)output(['error'=>'JSON required.'],415);
    $data=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
    $op=$data['op']??'';$d=$data['data']??[];$device=(string)($data['device']??'');
    $db=db();
    if($op==='login'){
        $a=one($db,'SELECT * FROM accounts WHERE username=?',[trim((string)($d['username']??''))]);
        if(!$a||!password_verify((string)($d['password']??''),$a['password_hash']))output(['error'=>'Invalid username or password.'],401);
        if($a['status']!=='Active')output(['error'=>'This account has been suspended. Contact the administrator.'],403);
        if((!empty($d['phone'])||preg_match('/Android.+Mobile|iPhone|iPod|Windows Phone/i',$_SERVER['HTTP_USER_AGENT']??''))&&$a['role']!=='Brgy Staff')output(['error'=>'Phone access is only available to Brgy Staff accounts. Please log in on a computer.'],403);
        session_regenerate_id(true);$_SESSION=['username'=>$a['username'],'role'=>$a['role'],'csrf'=>bin2hex(random_bytes(32))];
        log_db($db,$a,'User','Logged in',$device);
        output(state($db,$a));
    }
    $a=isset($_SESSION['username'])?one($db,'SELECT * FROM accounts WHERE username=?',[$_SESSION['username']]):null;
    if(!$a||$a['status']!=='Active'){$_SESSION=[];output(['error'=>'Please log in.'],401);}
    $_SESSION['role']=$a['role'];
    if($op==='state')output(state($db,$a));
    if(!hash_equals($_SESSION['csrf']??'',(string)($data['csrf']??'')))output(['error'=>'Session validation failed. Please refresh.'],403);
    if($op==='logout'){log_db($db,$a,'User','Logged out',$device);$_SESSION=[];session_destroy();output(['ok'=>true]);}
    $db->beginTransaction();
    mutate($db,$a,$op,$d);
    $logs=$data['logs']??[];
    foreach(array_slice(is_array($logs)?$logs:[],0,50) as $l){
        log_db($db,$a,($l['type']??'')==='User'?'User':'Activity',(string)($l['action']??$op),$device);
    }
    if(!$logs)log_db($db,$a,in_array($op,['savePassword','saveProfile','createAcc','toggleAcct','delAcct'],true)?'User':'Activity',$op,$device);
    $db->commit();
    $a=one($db,'SELECT * FROM accounts WHERE username=?',[$a['username']]);
    output(state($db,$a));
}catch(DomainException $e){if(isset($db)&&$db->inTransaction())$db->rollBack();output(['error'=>$e->getMessage()],400);}
catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log((string)$e);output(['error'=>'Database request failed. Check the XAMPP MySQL service, database import, credentials, or conflicting records.'],500);}
