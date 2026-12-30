<?php
function ce_next(string $value): string
{
    return preg_match('~^(?:theme|service_details|catalogue|favourites|cart|profile|payments|receipt|payment_checkout|book_(?:wed|birthd|anni|other))\.php(?:\?[a-zA-Z0-9_=.%&+-]{1,300})?$~D', $value) ? $value : 'profile.php';
}

function ce_rate_allowed(string $scope, int $limit=8): bool
{
    global $con;
    $key = hash('sha256', $scope.'|'.($_SERVER['REMOTE_ADDR'] ?? 'cli'), true);
    $stmt = $con->prepare('INSERT INTO ce_rate_limits(bucket,started_at,attempts) VALUES (?,NOW(),1)
        ON DUPLICATE KEY UPDATE attempts=IF(started_at<=NOW()-INTERVAL 15 MINUTE,1,attempts+1),
        started_at=IF(attempts=1,NOW(),started_at)');
    $stmt->bind_param('s',$key);
    if (!$stmt->execute()) return false;
    $read = $con->prepare('SELECT attempts FROM ce_rate_limits WHERE bucket=?');
    $read->bind_param('s',$key);
    $read->execute();
    $attempts = $read->get_result()->fetch_row()[0] ?? PHP_INT_MAX;
    if (random_int(1,50)===1) $con->query('DELETE FROM ce_rate_limits WHERE started_at < NOW()-INTERVAL 1 DAY LIMIT 1000');
    return $attempts <= $limit;
}

function ce_verify_password(string $password, string $stored): bool
{
    return $password !== '' && strlen($password)<=72 && password_verify($password, $stored);
}
function ce_password_valid(string $password): bool
{
    return strlen($password)>=10 && strlen($password)<=72 && preg_match('/[A-Z]/',$password)
        && preg_match('/[a-z]/',$password) && preg_match('/[0-9]/',$password) && !str_contains($password,"\0");
}

function ce_refresh_auth(string $hash): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['auth_stamp']=hash('sha256',$hash);
    $_SESSION['activity']=time();
    $_SESSION['start']=time();
}

function ce_validate_session(): void
{
    global $con;
    $queries = [
        'customer'=>'SELECT pswd,session_version FROM registration WHERE id=? AND active=1',
        'admin'=>'SELECT pswd,0 FROM admin WHERE id=?',
        'vendor'=>"SELECT u.password_hash,u.session_version FROM users u JOIN vendors v ON v.user_id=u.id WHERE u.id=? AND u.role='vendor' AND u.active=1 AND v.active=1"
    ];
    foreach ($queries as $role=>$sql) {
        $id = $_SESSION[$role.'_id'] ?? 0;
        if (!$id) continue;
        $stmt = $con->prepare($sql);
        $stmt->bind_param('i',$id);
        $stmt->execute();
        [$hash,$version] = $stmt->get_result()->fetch_row() ?? [null,null];
        if (!$hash || (int)$version !== ($_SESSION['session_version'] ?? -1)
            || !hash_equals(hash('sha256',$hash),$_SESSION['auth_stamp'] ?? '')
            || time()-($_SESSION['activity']??0)>3600 || time()-($_SESSION['start']??0)>43200) {
            $_SESSION=[];
            session_regenerate_id(true);
            return;
        }
        $_SESSION['activity']=time();
    }
}

function ce_sign_in(string $role): string
{
    global $con;
    if ($_SERVER['REQUEST_METHOD']!=='POST') return '';
    if (!ce_csrf_verify()) return 'Your session expired. Please try again.';
    [$query,$name,$pass] = match ($role) {
        'vendor'=>["SELECT u.id,u.name,u.session_version,u.password_hash AS pswd FROM users u JOIN vendors v ON v.user_id=u.id WHERE u.email=? AND u.role='vendor' AND u.active=1 AND v.active=1 LIMIT 1",'email','password'],
        'admin'=>['SELECT id,nm AS name,pswd FROM admin WHERE nm=? LIMIT 1','nm','pwd'],
        'customer'=>['SELECT id,unm AS name,pswd,session_version FROM registration WHERE (unm=? OR email=?) AND active=1 LIMIT 1','unm','pswd']
    };
    $identity = trim($_POST[$name]??'');
    $password = $_POST[$pass]??'';
    if ($identity==='' || strlen($identity)>190 || $password==='' || strlen($password)>72) {
        return 'Check your sign-in details or contact the planning team for help.';
    }
    if (!ce_rate_allowed('login-'.$role,45) || !ce_rate_allowed('login-'.$role.'-'.mb_strtolower($identity))) {
        http_response_code(429);
        return 'Too many attempts. Please wait 15 minutes and try again.';
    }
    $stmt=$con->prepare($query);
    if ($role==='customer') $stmt->bind_param('ss',$identity,$identity);
    else $stmt->bind_param('s',$identity);
    $stmt->execute();
    $row=$stmt->get_result()->fetch_assoc();
    if (!$row || !ce_verify_password($password, $row['pswd'])) {
        if (!$row && strlen($password)<=72) password_hash($password,PASSWORD_DEFAULT);
        return 'Check your sign-in details or contact the planning team for help.';
    }
    $_SESSION=[$role.'_id'=>(int)$row['id'],match($role) {
        'customer'=>'uname','vendor'=>'vendor_name','admin'=>'admin'
    }=>$row['name']];
    $_SESSION['session_version']=(int)($row['session_version']??0);
    ce_refresh_auth($row['pswd']);
    ce_redirect($role==='customer' ? ce_next($_GET['next']??'') : 'index.php');
}

function ce_logout(string $location): void
{
    if ($_SERVER['REQUEST_METHOD']!=='POST' || !ce_csrf_verify()) {
        http_response_code(403);
        require __DIR__.'/../error.php';
        exit;
    }
    $_SESSION=[];
    $cookie=session_get_cookie_params();
    setcookie(session_name(),'',time()-86400,$cookie['path'],$cookie['domain'],$cookie['secure'],true);
    session_destroy();
    ce_redirect($location);
}
