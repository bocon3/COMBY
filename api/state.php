<?php
declare(strict_types=1);
function run(PDO $db, string $sql, array $args=[]): PDOStatement {
    $s=$db->prepare($sql); $s->execute($args); return $s;
}
function one(PDO $db,string $sql,array $args=[]): ?array {
    return run($db,$sql,$args)->fetch() ?: null;
}
function require_that(bool $ok, string $message='Access denied.'): void {
    if (!$ok) throw new DomainException($message);
}
function account_ui(array $a): array {
    return ['username'=>$a['username'],'role'=>$a['role'],'barangay'=>$a['barangay'],'status'=>$a['status'],
        'fullName'=>$a['full_name'],'position'=>$a['position'],'email'=>$a['email'],'phone'=>$a['phone'],'address'=>$a['address']];
}
function log_db(PDO $db,array $a,string $type,string $action,string $device=''): void {
    run($db,'INSERT INTO logs(t,username,role,type,action,device,ip_address) VALUES (?,?,?,?,?,?,?)',
        [date('Y-m-d H:i'),$a['username'],$a['role'],$type,mb_cut($action,200),mb_cut($device,100),$_SERVER['REMOTE_ADDR']??'—']);
}
function mb_cut(string $s,int $max): string {
    return function_exists('mb_substr') ? mb_substr($s,0,$max) : substr($s,0,$max);
}
function state(PDO $db,array $a): array {
    $admin=$a['role']==='Administrator';
    $scope=$admin?[]:[$a['barangay']];
    $where=$admin?'':' WHERE barangay=?';
    $bs=run($db,'SELECT name,pct,hh,lat,lng FROM barangays ORDER BY id')->fetchAll();
    foreach($bs as &$b){$b['pct']=(float)$b['pct'];$b['hh']=(int)$b['hh'];$b['lat']=(float)$b['lat'];$b['lng']=(float)$b['lng'];} unset($b);
    $rs=run($db,'SELECT barangay,year,hh,mag FROM records'.$where.' ORDER BY id',$scope)->fetchAll();
    foreach($rs as &$r){foreach(['year','hh','mag'] as $k)$r[$k]=(int)$r[$k];} unset($r);
    $hs=run($db,'SELECT * FROM households'.$where.' ORDER BY id',$scope)->fetchAll();
    $members=[];$answers=[];
    $join=$admin?'':' WHERE h.barangay=?';
    foreach(run($db,'SELECT m.* FROM household_members m JOIN households h ON h.id=m.household_id'.$join.' ORDER BY m.member_no',$scope)->fetchAll() as $m){
        $members[$m['household_id']][]=['age'=>$m['age']===null?'':(string)$m['age'],'sex'=>$m['sex']??'','role'=>$m['family_role'],'civil'=>$m['civil_status'],'edu'=>$m['education']];
    }
    foreach(run($db,'SELECT s.* FROM survey_answers s JOIN households h ON h.id=s.household_id'.$join,$scope)->fetchAll() as $s){
        $val=$s['answer']??'';
        if(in_array($s['q_key'],['q15','q19','q28','q32','q34'],true))$val=$val===''?[]:explode(', ',$val);
        $answers[$s['household_id']][$s['q_key']]=$val;
    }
    $households=[];
    foreach($hs as $h){
        $x=['id'=>$h['id'],'head'=>$h['head'],'barangay'=>$h['barangay'],'address'=>$h['address'],
            'members'=>(int)$h['members'],'income'=>(float)$h['income'],'occupation'=>$h['occupation'],
            'education'=>$h['education'],'housing'=>$h['housing'],'services'=>$h['services'],'status'=>$h['status'],
            'lat'=>$h['lat']===null?null:(float)$h['lat'],'lng'=>$h['lng']===null?null:(float)$h['lng'],
            'remarks'=>$h['remarks'],'by'=>$h['submitted_by'],'date'=>$h['form_date'],'geoSrc'=>$h['geo_src'],
            'geoAt'=>$h['geo_at'],'actedBy'=>$h['acted_by'],'actedOn'=>$h['acted_on']];
        if(isset($answers[$h['id']])||isset($members[$h['id']])||$h['consent']||$h['consent_name']){
            $x['survey']=array_merge(['head'=>$h['head'],'purok'=>$h['address'],'members'=>(string)$h['members'],
                'children'=>(string)$h['children'],'seniors'=>(string)$h['seniors'],'sig'=>$h['consent_name'],
                'sdate'=>$h['consent_date'],'consent'=>$h['consent']?['agree']:[],
                'mem'=>$members[$h['id']]??[]],$answers[$h['id']]??[]);
        }
        $households[]=$x;
    }
    $accounts=$admin?array_map('account_ui',run($db,'SELECT * FROM accounts ORDER BY username')->fetchAll()):[account_ui($a)];
    $logs=$admin?run($db,'SELECT id,t,username AS `user`,role,type,action,device,ip_address AS ip FROM logs ORDER BY id DESC')->fetchAll():[];
    $notifs=run($db,'SELECT id,brgy,text,time,is_read FROM notifs'.($admin?'':' WHERE brgy=?').' ORDER BY id DESC',$scope)->fetchAll();
    foreach($notifs as &$n){$n['read']=(bool)$n['is_read'];unset($n['is_read']);}unset($n);
    $reports=[];
    foreach(run($db,'SELECT * FROM reports'.$where.' ORDER BY sent_at DESC,id DESC',$scope)->fetchAll() as $r){
        $data=json_decode($r['trend']??'',true);
        // Legacy rows may contain only a plain-text trend.
        $summary=is_array($data)?($data['summary']??''):htmlspecialchars($r['trend']??'',ENT_QUOTES,'UTF-8');
        $reports[]=['id'=>$r['id'],'brgy'=>$r['barangay'],'by'=>$r['submitted_by'],'at'=>$r['sent_at'],
            'total'=>(int)$r['total'],'approved'=>(int)$r['approved'],'review'=>(int)$r['under_review'],
            'returned'=>(int)$r['returned'],'pending'=>(int)$r['pending'],'trend'=>$summary,
            'rows'=>is_array($data)?($data['rows']??[]):[],'status'=>$r['status']];
    }
    $nextHH=(int)$db->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id,4) AS UNSIGNED)),0)+1 FROM households")->fetchColumn();
    $nextRP=(int)$db->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id,4) AS UNSIGNED)),0)+1 FROM reports")->fetchColumn();
    return ['user'=>account_ui($a),'barangays'=>$bs,'records'=>$rs,'households'=>$households,'accounts'=>$accounts,
        'logs'=>$logs,'notifs'=>$notifs,'reports'=>$reports,'nextHH'=>$nextHH,'nextRP'=>$nextRP,'csrf'=>$_SESSION['csrf']];
}
