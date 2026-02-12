<?php

require("cnFrame/Frame.php");
$APITYPE_PDD_SKU = "pddsku";
$APITYPE_PDD_TOKEN = "pddToken";
$APITYPE_PDD_SEARCH = "pddsearch";

$arr = explode("?",$_SERVER['REQUEST_URI']);
$uri = $arr[0];



if($uri == "/switch"){
    $f = fopen("android.log","a+");
    $latitude = $_GET['latitude'];
    $str = date("Y-m-d H:i:s",time())."\t"." http,latitude=".$latitude;
    
    fwrite($f,$str."\n");
    fclose($f);
//    file_put_contents("android.log","111");
    echo "SUCCESS";
}





//处理html页面
if($uri == "/"){
    session_start();
    include("index.html");
    exit;
}

header("Content-type: application/json; charset=utf-8");
$redis = new Redis();
$redis->pconnect("127.0.0.1", 6379, 0, NULL, 0, 0);
$arr = explode("?",$_SERVER['REQUEST_URI']);

require("format.php");

require("api/auto/scan.php");
require("api/pdd/goods.php");
require("api/pdd/token.php");
require("api/public/ip.php");
require("api/public/live.php");
require("api/public/token.php");
require("api/public/ua.php");
require("api/admin/user.php");
require("api/admin/token.php");
require("api/user/user.php");
require("api/user/order.php");
require("api/user/analysis.php");
require("api/user/pddToken.php");
require("api/admin/analy.php");
require("api/admin/proxy.php");
require("api/pdd/qqGuid.php");
require("api/public/randAddr.php");

function msectime()
{
    list($msec, $sec) = explode(' ', microtime());
    $msectime =  (float)sprintf('%.0f', (floatval($msec) + floatval($sec)) * 1000);
    return $msectime;
}


function replace_ags($text){
    $text = str_replace("'","",$text);
    $text = str_replace("!","",$text);
    $text = str_replace("\\","",$text);
    $text = str_replace("/","",$text);
    return $text;
}


//记录用户URL，POST数据主体大小，提交时间，写到日志文件
$ip = $_SERVER['REMOTE_ADDR'];  
$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];

$bodysize = strlen(file_get_contents("php://input"));



$f = fopen("log.txt", "a");
fwrite($f, date("Y-m-d H:i:s")." ".$ip." ".$method." ".$uri." ".$bodysize."\n");
fclose($f);



?>