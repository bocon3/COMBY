<?php
declare(strict_types=1);
function role_is(array $a,string $r): void {require_that($a['role']===$r);}
function household_for(PDO $db,array $a,string $id): array {
    $h=one($db,'SELECT * FROM households WHERE id=? AND barangay=? FOR UPDATE',[$id,$a['barangay']]);
    require_that($h!==null,'Household not found or no longer accessible.');return $h;
}
function editable_db(array $h): bool {return in_array($h['status'],['Draft','Returned'],true);}
function textval(array $x,string $key,int $max=120): string {return mb_cut(trim((string)($x[$key]??'')),$max);}
function coords(array $x): array {
    $lat=$x['lat']??null;$lng=$x['lng']??null;
    require_that(($lat===null&&$lng===null)||(is_numeric($lat)&&is_numeric($lng)&&abs((float)$lat)<=90&&abs((float)$lng)<=180),'Invalid coordinates.');
    return [$lat,$lng];
}
function add_notif(PDO $db,array $a,string $msg): void {
    run($db,'INSERT INTO notifs(brgy,text,time,is_read) VALUES (?,?,?,0)',[$a['barangay'],mb_cut($msg,300),date('Y-m-d H:i')]);
}
function save_survey(PDO $db,array $a,array $h,bool $new): void {
    role_is($a,'Brgy Staff');
    $id=(string)($h['id']??'');require_that((bool)preg_match('/^HH-\d{4,7}$/D',$id),'Invalid household ID.');
    if(!$new){$old=household_for($db,$a,$id);require_that(editable_db($old),'This form is no longer editable.');}
    $s=$h['survey']??[]; $status=$h['status']??'';
    require_that(in_array($status,['Draft','Submitted'],true),'Invalid form status.');
    $head=textval($h,'head');$address=textval($h,'address');$n=(int)($h['members']??0);
    require_that($head!==''&&$address!==''&&$n>0,'Household name, address and members are required.');
    [$lat,$lng]=coords($h);
    if($status==='Submitted')require_that(in_array('agree',$s['consent']??[],true)&&$lat!==null,'Consent and geotag are required.');
    $education=$h['education']??null;$housing=$h['housing']??null;$services=$h['services']??null;
    require_that(in_array($education,['No schooling','Elementary undergrad/grad','Secondary undergrad','Secondary graduate','Tertiary'],true)
        &&in_array($housing,['Poor','Fair','Good'],true)&&in_array($services,['Limited','Moderate','Full'],true),'Invalid survey summary.');
    $values=[$head,$a['barangay'],$address,$n,max(0,(int)($s['children']??0)),max(0,(int)($s['seniors']??0)),
        max(0,(float)($h['income']??0)),textval($h,'occupation'),$education,$housing,$services,$status,$lat,$lng,
        textval($h,'geoSrc',60)?:null,textval($h,'geoAt',16)?:null,$status==='Submitted'?'':textval($h,'remarks',300),
        $a['username'],date('Y-m-d'),in_array('agree',$s['consent']??[],true)?1:0,textval($s,'sig',60),textval($s,'sdate',10)?:null];
    $cols='head,barangay,address,members,children,seniors,income,occupation,education,housing,services,status,lat,lng,geo_src,geo_at,remarks,submitted_by,form_date,consent,consent_name,consent_date';
    if($new){run($db,'INSERT INTO households(id,'.$cols.') VALUES ('.implode(',',array_fill(0,count($values)+1,'?')).')',array_merge([$id],$values));}
    else{run($db,'UPDATE households SET '.implode('=?,',explode(',',$cols)).'=? WHERE id=?',array_merge($values,[$id]));}
    run($db,'DELETE FROM household_members WHERE household_id=?',[$id]);
    foreach(array_slice($s['mem']??[],0,20) as $i=>$m){
        $sex=$m['sex']??'';require_that(in_array($sex,['','Male','Female'],true),'Invalid sex.');
        run($db,'INSERT INTO household_members(household_id,member_no,age,sex,family_role,civil_status,education) VALUES (?,?,?,?,?,?,?)',
            [$id,$i+1,($m['age']??'')===''?null:max(0,(int)$m['age']),$sex?:null,textval($m,'role',30),textval($m,'civil',20),textval($m,'edu',30)]);
    }
    run($db,'DELETE FROM survey_answers WHERE household_id=?',[$id]);
    foreach($s as $key=>$val){
        if(!preg_match('/^q(?:[7-9]|[12]\d|3[0-4])(?:_o)?$/D',(string)$key))continue;
        run($db,'INSERT INTO survey_answers(household_id,q_key,answer) VALUES (?,?,?)',[$id,$key,is_array($val)?implode(', ',$val):(string)$val]);
    }
    if($status==='Submitted')add_notif($db,$a,"Brgy Staff ({$a['username']}) submitted household form $id ($head) for review.");
}
function mutate(PDO $db,array $a,string $op,array $d): void {
    switch($op){
    case 'saveRec':
        role_is($a,'Administrator');$hh=(int)$d['hh'];$mag=(int)$d['mag'];$year=(int)$d['year'];
        require_that($hh>0&&$mag>=0&&$mag<=$hh&&$year>=1900&&$year<=2200,'Invalid poverty record.');
        run($db,'INSERT INTO records(barangay,year,hh,mag) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE hh=VALUES(hh),mag=VALUES(mag)',[$d['barangay'],$year,$hh,$mag]);break;
    case 'delRec':
        role_is($a,'Administrator');run($db,'DELETE FROM records WHERE barangay=? AND year=?',[$d['barangay'],$d['year']]);break;
    case 'saveBgy':
        role_is($a,'Administrator');[$lat,$lng]=coords($d);
        require_that(textval($d,'name',60)!==''&&$d['pct']>=0&&$d['pct']<=100&&$d['hh']>=0&&$lat!==null,'Invalid barangay.');
        run($db,'INSERT INTO barangays(name,pct,hh,lat,lng) VALUES (?,?,?,?,?)',[textval($d,'name',60),$d['pct'],$d['hh'],$lat,$lng]);break;
    case 'delBgy':
        role_is($a,'Administrator');run($db,'DELETE FROM barangays WHERE name=?',[$d['name']]);break;
    case 'saveProfile':
        $email=textval($d,'email',80);
        require_that(strlen(textval($d,'fullName',60))>=2&&($email===''||filter_var($email,FILTER_VALIDATE_EMAIL)),'Invalid profile details.');
        run($db,'UPDATE accounts SET full_name=?,position=?,email=?,phone=?,address=? WHERE username=?',
            [textval($d,'fullName',60),textval($d,'position',60),$email,textval($d,'phone',15),textval($d,'address'),$a['username']]);break;
    case 'savePassword':
        $current=(string)($d['current']??'');$new=(string)($d['new']??'');
        require_that(password_verify($current,$a['password_hash']),'Current password is incorrect.');
        require_that(strlen($new)>=6&&strlen($new)<=72&&$new!==$current,'Invalid new password.');
        run($db,'UPDATE accounts SET password_hash=? WHERE username=?',[password_hash($new,PASSWORD_DEFAULT),$a['username']]);break;
    case 'createAcc':
        role_is($a,'Administrator');$u=textval($d,'username',30);$pw=(string)($d['password']??'');$role=$d['role']??'';
        require_that((bool)preg_match('/^[A-Za-z0-9_.-]{1,30}$/D',$u)&&$pw!==''&&strlen($pw)<=72&&in_array($role,['Administrator','Brgy Staff','Barangay'],true),'Invalid account details.');
        $b=$role==='Administrator'?'Municipal-wide':textval($d,'barangay',60);
        require_that($role==='Administrator'||one($db,'SELECT id FROM barangays WHERE name=?',[$b])!==null,'Invalid barangay.');
        run($db,'INSERT INTO accounts(username,password_hash,role,barangay,status) VALUES (?,?,?,?,?)',[$u,password_hash($pw,PASSWORD_DEFAULT),$role,$b,'Active']);break;
    case 'toggleAcct':
        role_is($a,'Administrator');require_that(strcasecmp($d['username'],$a['username'])!==0,'Cannot suspend your own account.');
        run($db,"UPDATE accounts SET status=IF(status='Active','Suspended','Active') WHERE username=?",[$d['username']]);break;
    case 'delAcct':
        role_is($a,'Administrator');require_that(strcasecmp($d['username'],$a['username'])!==0,'Cannot delete your own account.');
        run($db,'DELETE FROM accounts WHERE username=?',[$d['username']]);break;
    case 'wzDraft':case 'wzSubmit':
        save_survey($db,$a,$d['household'],(bool)$d['new']);break;
    case 'delHH':
        role_is($a,'Brgy Staff');$h=household_for($db,$a,$d['id']);require_that(editable_db($h),'This form is no longer editable.');
        run($db,'DELETE FROM households WHERE id=?',[$h['id']]);break;
    case 'submitDrafts':
        role_is($a,'Brgy Staff');$ids=$d['ids']??[];require_that(is_array($ids)&&count($ids)>0,'No draft forms.');
        foreach($ids as $id){$h=household_for($db,$a,$id);require_that(editable_db($h),'A form is no longer editable.');
            require_that((bool)$h['consent']&&$h['lat']!==null&&$h['lng']!==null,'All submitted forms need consent and geotags.');
            run($db,"UPDATE households SET status='Submitted',submitted_by=?,form_date=?,remarks='' WHERE id=?",[$a['username'],date('Y-m-d'),$id]);}
        add_notif($db,$a,'Brgy Staff ('.$a['username'].') submitted '.count($ids).' household form(s) for review.');break;
    case 'saveGeo':
        role_is($a,'Brgy Staff');$h=household_for($db,$a,$d['id']);[$lat,$lng]=coords($d);require_that($lat!==null,'Missing geotag.');
        run($db,'UPDATE households SET lat=?,lng=?,geo_src=?,geo_at=? WHERE id=?',[$lat,$lng,textval($d,'geoSrc',60),date('Y-m-d H:i'),$h['id']]);break;
    case 'decide':
        role_is($a,'Barangay');$h=household_for($db,$a,$d['id']);require_that($h['status']!=='Draft'&&in_array($d['status'],['Approved','Under Review','Returned'],true),'Invalid form action.');
        run($db,'UPDATE households SET status=?,remarks=?,acted_by=?,acted_on=? WHERE id=?',[$d['status'],textval($d,'remarks',300),$a['username'],date('Y-m-d H:i'),$h['id']]);break;
    case 'readAll':
        role_is($a,'Barangay');run($db,'UPDATE notifs SET is_read=1 WHERE brgy=?',[$a['barangay']]);break;
    case 'genReport':
        role_is($a,'Barangay');break;
    case 'submitReport':
        role_is($a,'Barangay');
        $id=(string)$d['id'];require_that((bool)preg_match('/^RP-\d{3,7}$/D',$id),'Invalid report ID.');
        $hs=run($db,"SELECT id,head,status,submitted_by AS `by`,remarks FROM households WHERE barangay=? AND status<>'Draft' ORDER BY id",[$a['barangay']])->fetchAll();
        require_that(count($hs)>0,'No submitted forms.');
        $counts=array_count_values(array_column($hs,'status'));
        // Keep only the original formatting tags; escape everything else.
        $summary=strip_tags((string)($d['trend']??''));
        $summary=htmlspecialchars($summary,ENT_QUOTES,'UTF-8');
        run($db,'INSERT INTO reports(id,barangay,submitted_by,sent_at,total,approved,under_review,returned,pending,trend,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [$id,$a['barangay'],$a['username'],date('Y-m-d H:i'),count($hs),$counts['Approved']??0,$counts['Under Review']??0,$counts['Returned']??0,$counts['Submitted']??0,json_encode(['summary'=>$summary,'rows'=>$hs],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'Submitted']);break;
    case 'receiveReport':
        role_is($a,'Administrator');run($db,"UPDATE reports SET status='Received' WHERE id=?",[$d['id']]);break;
    default: throw new DomainException('Unknown action.');
    }
}
