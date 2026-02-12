<?php


//获取UA
if($uri == "/get/ua"){
    $index = $_GET['index'];
    if(!$index){
        $index = 0;
    }
    $data = $cnSql->read_only("ua_list","system='android' limit $index,1");
    echo urldecode($data['ua']);
}



//记录用户ua
if($uri == "/ua"){
    $ua = $_SERVER['HTTP_USER_AGENT'];
    $agent = strtolower($ua);
    $r = $_GET['r'];
    $system = 'win';
    if(strpos($agent, 'iphone') || strpos($agent, 'ipad'))
    {
         $system = 'ios';
    } 
      
    if(strpos($agent, 'android'))
    {
        $system = 'android';
    }
    if(strpos($agent, 'macintosh'))
    {
        $system = 'mac';
    }
    $web = "web";
    if(strpos($agent,"micromessenger")){
        $web = "wechat";
    }
    
    if($cnSql->read_only("ua_list","ua='$ua'") == NULL){
        $inDat['ua'] = $ua;
        $inDat['system'] = $system;
        $inDat['web'] = $web;
        $cnSql->insert_json("ua_list",$inDat);
    }
    
    
    
    if($r != ""){
        header("Location: $r");
    }
}



?>