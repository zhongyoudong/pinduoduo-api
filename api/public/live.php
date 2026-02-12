<?php


#记录无痕地址
if($uri == "/wuhen/push/url"){
    file_put_contents("wuhen.txt",$_POST['url']);    
}

#取出无痕地址
if($uri == "/wuhen/pull/url"){
    echo file_get_contents("wuhen.txt");    
}




?>