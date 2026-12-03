<?php

// ---------- Database ----------

//run query
function run_query($sql, $params=[])
{
    global $connect;
    $result=sqlsrv_query($connect, $sql, $params);
    if($result===false)
        die(print_r(sqlsrv_errors(),true));
    return $result;
}

//all rows
function fetch_all($sql, $params=[])
{
    $result=run_query($sql, $params);
    $rows=[];
    while($row=sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)){
        $rows[]=$row;
    }
    return $rows;
}

//first row
function fetch_one($sql, $params=[])
{
    $result=run_query($sql, $params);
    $row=sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
    return $row ? $row : null;
}

//single value
function fetch_value($sql, $params=[])
{
    $row=fetch_one($sql, $params);
    return $row ? reset($row) : null;
}

//one column
function fetch_column($sql, $params=[])
{
    $list=[];
    foreach(fetch_all($sql, $params) as $row){
        $list[]=reset($row);
    }
    return $list;
}

// ---------- Page Helpers ----------

//escape text
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

//url
function url($path='')
{
    return BASE_URL.ltrim($path, '/');
}

//file url with version (loads the newest file)
function asset($path)
{
    return url($path).'?v='.filemtime(__DIR__.'/../'.$path);
}

function redirect($path)
{
    header('Location: '.url($path));
    exit;
}

// ---------- Login and Roles ----------

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in()
{
    return isset($_SESSION['user']);
}

function is_player()
{
    return is_logged_in() && $_SESSION['user']['role']==='player';
}

function is_manager()
{
    return is_logged_in() && $_SESSION['user']['role']==='manager';
}

//role check
function require_role($role)
{
    if(!is_logged_in()){
        set_flash('danger', 'Please log in first.');
        redirect('login.php');
    }
    if($_SESSION['user']['role']!==$role){
        set_flash('danger', 'You do not have access to that page.');
        redirect('index.php');
    }
}

// ---------- Flash Messages ----------

function set_flash($type, $message)
{
    $_SESSION['flash']=['type'=>$type, 'message'=>$message];
}

function show_flash()
{
    if(!empty($_SESSION['flash'])){
        $f=$_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="container mt-3"><div class="alert alert-'.e($f['type']).' alert-dismissible fade show">'
            .e($f['message']).'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>';
    }
}

// ---------- CSRF ----------

function csrf_token()
{
    if(empty($_SESSION['csrf'])){
        $_SESSION['csrf']=bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="'.csrf_token().'">';
}

function check_csrf()
{
    if(($_POST['csrf'] ?? '')!==($_SESSION['csrf'] ?? null)){
        die('Invalid form submission. Please go back and try again.');
    }
}

// ---------- Formatting ----------

function peso($amount)
{
    return '&#8369;'.number_format((float)$amount, 2);
}

//time format
function fmt_time($time)
{
    return date('g:i A', strtotime($time));
}

//date format
function fmt_date($date)
{
    return date('F j, Y', strtotime($date));
}

//time value
function hms($time)
{
    return substr($time, 0, 8);
}

function avatar_url($avatar)
{
    return $avatar ? url($avatar) : url('assets/img/default-avatar.svg');
}

// ---------- File Upload ----------

function save_upload($field, $destination)
{
    if(empty($_FILES[$field]['name']) || $_FILES[$field]['error']!==UPLOAD_ERR_OK)
        return null;

    //allowed files
    $allowfile=['jpg', 'jpeg', 'png', 'webp'];

    //file type and size
    $filetype=strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if(!in_array($filetype, $allowfile) || $_FILES[$field]['size']>3*1024*1024)
        return null;

    //image check
    if(getimagesize($_FILES[$field]['tmp_name'])===false)
        return null;

    //file name
    $targetfilepath=$destination.'/'.uniqid('img_').'.'.$filetype;
    move_uploaded_file($_FILES[$field]['tmp_name'], __DIR__.'/../'.$targetfilepath);
    return $targetfilepath;
}

// ---------- Court Availability ----------

//court slots
function get_court_slots($court, $date)
{
    //bookings
    $booked=fetch_all("SELECT start_time, end_time FROM BOOKINGS
                       WHERE court_id=? AND booking_date=? AND status='confirmed'",
                       [$court['court_id'], $date]);

    //blocked hours
    $blocked=fetch_all("SELECT start_time, end_time FROM BLOCKED_HOURS
                        WHERE court_id=? AND block_date=?",
                        [$court['court_id'], $date]);

    $slots=[];
    $hour=(int)substr($court['open_time'], 0, 2);
    $close=(int)substr($court['close_time'], 0, 2);

    for(; $hour<$close; $hour++){
        $start=sprintf('%02d:00:00', $hour);
        $end=sprintf('%02d:00:00', $hour+1);
        $status='open';

        //past
        if(strtotime("$date $start")<=time())
            $status='past';

        //booked
        foreach($booked as $b){
            if($start<hms($b['end_time']) && $end>hms($b['start_time']))
                $status='booked';
        }

        //blocked
        foreach($blocked as $b){
            if($start<hms($b['end_time']) && $end>hms($b['start_time']))
                $status='blocked';
        }

        $slots[]=['start'=>$start, 'end'=>$end, 'status'=>$status];
    }
    return $slots;
}

//range check
function is_range_available($court, $date, $start, $end)
{
    if($start>=$end || $start<hms($court['open_time']) || $end>hms($court['close_time']))
        return false;

    foreach(get_court_slots($court, $date) as $slot){
        if($slot['start']>=$start && $slot['end']<=$end && $slot['status']!=='open')
            return false;
    }
    return true;
}

//slots taken
function slots_taken($openPlayId)
{
    return (int)fetch_value('SELECT COALESCE(SUM(slots), 0) FROM OPEN_PLAY_REGISTRATIONS WHERE open_play_id=?',
                            [$openPlayId]);
}

//manager venue
function my_venue()
{
    return fetch_one('SELECT * FROM VENUES WHERE manager_id=?', [current_user()['id']]);
}
