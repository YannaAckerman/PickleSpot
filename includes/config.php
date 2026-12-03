<?php

//database credentials
$serverName='DESKTOP-404FQ9M\SQLEXPRESS';
$connectionOptions=[
    "Database"=>"PICKLESPOT",
    "Uid"=>"",
    "PWD"=>"",
    "CharacterSet"=>"UTF-8",
    "ReturnDatesAsStrings"=>true
    ];

//connect to the database
$connect=sqlsrv_connect($serverName,$connectionOptions);
if($connect==false)
    die(print_r(sqlsrv_errors(),true));

//timezone
date_default_timezone_set('Asia/Manila');

//session
session_start();

//base url
$docRoot=str_replace('\\','/',realpath($_SERVER['DOCUMENT_ROOT']));
$project=str_replace('\\','/',realpath(__DIR__.'/..'));
define('BASE_URL', rtrim(substr($project, strlen($docRoot)), '/').'/');

require_once __DIR__.'/functions.php';
