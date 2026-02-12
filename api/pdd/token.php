<?php


//获取一条解析专用的TOKEN
if($uri == "/api/pdd/token/one"){
    $index = $redis->get("pdd:token:sku:index");
    if($index == null){
        $index = 0;
    }
    $data = $cnSql->custom("SELECT id,pdd_token FROM `pdd_token_all` WHERE pdd_unline=0 and invoke=1 limit $index,1");
    if($data == null){
        $index = 0;
        $data = $cnSql->custom("SELECT id,pdd_token FROM `pdd_token_all` WHERE pdd_unline=0 and invoke=1 limit $index,1");
    }

    if($data == null){
        $outJson->code = 400;
        $outJson->index = $index;
        $outJson->msg = "NOT TOKEN";
    }else{
        $outJson->code = 0;
        $outJson->data = $data;
        $outJson->index = $index;
        $outJson->msg = "SUCCESS";
    }
    $index = $index + 1;
    $redis->set("pdd:token:sku:index",$index);
    echo json_encode($outJson);
}



#小号转换
if($uri == "/api/v3/proxy/token/reset/login"){
    $accessToken = $_SERVER['HTTP_ACCESSTOKEN'];
    $headers[] = "Accept: */*";
	$headers[] = "User-Agent: Mozilla/4.0 (compatible; MSIE 9.0; Windows NT 6.1; 125LA; .NET CLR 2.0.50727; .NET CLR 3.0.04506.648; .NET CLR 3.5.21022)";
	$headers[] = "Content-Type: application/json";
	$headers[] = "accessToken: ".$accessToken;
    $ret = $cnNl->http("http://apiv2.yangkeduo.com/api/galilei/refresh/token?pdduid=0","","",30,$headers);
    $retJson = json_decode($ret['data']);
    $new_token = $retJson->access_token;
    if($new_token != ""){
        if($accessToken != $new_token){
            //转换成功
            $inDat['pdd_token'] = $new_token;
            $inDat['pdd_time'] = date("Y-m-d H:i:s",time());
            $inDat['pdd_new'] = 1;
            $inDat['pdd_from'] = '转换';
        }else{
            $inDat['pdd_token'] = $new_token;
            $inDat['pdd_time'] = date("Y-m-d H:i:s",time());
            $inDat['pdd_new'] = 0;
            $inDat['pdd_from'] = '转换';
            //未转换成功
        }
        $cnSql->insert_json("guest_token",$inDat);
    }
    echo json_encode($retJson);
}



#小号加密
if($uri == "/api/soft/token/encode"){
    $accessToken = $_SERVER['HTTP_ACCESSTOKEN'];
    $pdd_ua = $_SERVER['HTTP_USER_AGENT'];
    $pdd_token = $accessToken;
    $ehttp = new ehttp();
    $ehttp->open("GET","http://apiv2.yangkeduo.com/api/galilei/refresh/token?pdduid=0");
    $ehttp->setUserAgent($pdd_ua);
    $ehttp->setHeader("AccessToken",$pdd_token);
    $ehttp->setContentType("application/json");
    $dat = $ehttp->send();
    $retJson = json_decode($dat);
    if($retJson->uid){
        $uid = $retJson->uid;
        $token = $retJson->access_token;
        $inDat['check_time'] = date("Y-m-d H:i:s",time());
        $inDat['pdd_token'] = $token;
        $inDat['pdd_uid'] = $uid;
        $inDat['pdd_ua'] = $pdd_ua;
        //如果token已经刷新成功，则写入更新时间
        if($pdd_token != $token){
            $inDat['update_time'] = date("Y-m-d H:i:s",time());
        }else{
            $inDat['update_time'] = "0000-00-00 00:00:00";
        }
        $sql_id = $cnSql->insert_json("pdd_token_all",$inDat);
        $enbuff = $cnSafe->byteToHex($cnSafe->byteMov_de($cnSafe->key_de($token,"mobile")));
        $outJson->enc_buff = $enbuff;
        echo json_encode($outJson);
    }
}

#通过uid获取小号（即将弃用，转为内部使用，修改接口名字）

if($uri == "/api/soft/token/find"){
    $uid = $_GET['uid'];
    $data = $cnSql->read_only("pdd_token_all","pdd_uid=$uid");
    if($data == null){
        $outJson->code = 400;
        $outJson->msg = "ERROR";
    }else{
        $outJson->code = 0 ;
        $outJson->data = $data;
        $outJson->msg = "SUCCESS";
    }
    echo json_encode($outJson);
}


//启动新接口
if($uri == "/api/pdd/token/find"){
    $uid = $_GET['uid'];
    $data = $cnSql->read_only("pdd_token_all","pdd_uid=$uid");
    if($data == null){
        $outJson->code = 400;
        $outJson->msg = "ERROR";
    }else{
        $outJson->code = 0 ;
        $outJson->data = $data;
        $outJson->msg = "SUCCESS";
    }
    echo json_encode($outJson);
}


//小号续期
//续约条件：没有过期的情况下，需匹配uuid是否一致（避免造成uuid失效）
//续约条件：过期的情况下，无需匹配uuid是否一致，直接生成uuid并续约
if($uri == "/api/token/uuid/renew"){
    $uuid = $_GET['uuid'];
    $day = intval($_GET['day']);
    $arr = explode("-",$uuid);
    $id = hexdec($arr[0]);
    $data = $cnSql->read_only("pdd_token_all","id=$id");
    if($data == null){
        $outJson->code = 400;
        $outJson->msg = "账号不存在";
        echo json_encode($outJson);
        exit;
    }
    
    $uid = $data['pdd_uid'];
    $sql_id = $data['id'];

    //账号已过期，直使用用户提供的UUID并续约，这样能够保持uuid不变！
    if(time() > strtotime($data['expiration_time'])){
        
        if(strlen($arr[2]) != 32){
            $sig = md5($sql_id."pdd".$uid.rand(1000,9999).time());
            $uuid = dechex($sql_id)."-".$uid."-".$sig;
        }else{
            $uuid = dechex($sql_id)."-".$uid."-".$arr[2];
        }
        $up['uuid'] = $uuid;
        $up['expiration_time'] = date("Y-m-d H:i:s",time()+86400*$day);
        $up['lock_time'] = date("Y-m-d H:i:s",time());
        $up['export_num'] = intval($data['export_num']) + 1;
        $cnSql->update_json("pdd_token_all",$up,"id=$sql_id");
        $outJson->code = 0;
        $outJson->uuid = $uuid;
        $outJson->msg = "新续约成功";
        echo json_encode($outJson);
        exit;
    }else{
        //UUID未过期，需检测uuid是否一致，不一致的情况下不允许续约（如果强制续期则不检测）
        if($uuid != $data['uuid'] and $_GET['force'] != "1"){
            $outJson->code = 400;
            $outJson->msg = "uuid被占用中，无法续约";
            echo json_encode($outJson);
            exit;
        }else{
            if(strlen($arr[2]) != 32){
                $sig = md5($sql_id."pdd".$uid.rand(1000,9999).time());
                $uuid = dechex($sql_id)."-".$uid."-".$sig;
            }else{
                $uuid = dechex($sql_id)."-".$uid."-".$arr[2];
            }
            $up['uuid'] = $uuid;
            //$up['expiration_time'] = date("Y-m-d H:i:s",strtotime($data['expiration_time'])+86400*$day);
            $up['expiration_time'] = date("Y-m-d H:i:s",time()+86400*$day);
            $up['lock_time'] = date("Y-m-d H:i:s",time());
            $up['export_num'] = intval($data['export_num']) + 1;
            
            $cnSql->update_json("pdd_token_all",$up,"id=$sql_id");
            $outJson->code = 0;
            $outJson->uuid = $uuid;
            $outJson->msg = "原续约成功";
            echo json_encode($outJson);
            exit;
        }
    }

    echo json_encode($outJson);
}

//多多采购即将启动该方式找回小号！
if($uri == "/api/token/uuid"){
    $uuid = $_GET['uuid'];
    $uid = $_GET['uid'];
    $arr = explode("-",$uuid);
    $id = hexdec($arr[0]);
    if(count($arr)<2){
        $outJson->code = 40005;
        $outJson->msg = "账号格式错误";
        //暂时保留，即将弃用（暂时不弃用，用于多多采购订单的找回）
        $data = $cnSql->read_only("pdd_token_all","pdd_uid=$uid");
        if($data == null){
            $outJson->code = 400;
            $outJson->msg = "账号不存在";
        }else{
            $outJson->code = 0 ;
            $outJson->data = $data;
            $outJson->msg = "找回成功";
        }
        echo json_encode($outJson);
    }else{
        //优先使用新加密
        $data = $cnSql->read_only("pdd_token_all","id='$id'");
        if(!$data){
            $outJson->code = 40001;
            $outJson->msg = "账号不存在";
        }else if($data['uuid'] != $uuid){
            $outJson->code = 40002;
            $outJson->msg = "账号不存在或已过期";
            //如果uuid不匹配，尝试使用老方式（即将弃用）
            // if(count($arr)>2){
            //     $sql_id = hexdec($arr[0]);
            //     $pdd_uid = $arr[1];
            //     $sig = md5($sql_id."pdd".$pdd_uid);
            //     if($sig != $arr[2]){
            //         $outJson->code = 501;
            //         $outJson->msg = "not sig";
            //     }else{
            //         $data = $cnSql->read_only("pdd_token_all","id=$sql_id");
            //         $outJson->data = $data;
            //         $outJson->code = 0;
            //         $outJson->msg = "SUCCESS";
            //     }
        
            // }else{
            //     $outJson->code = 500;
            //     $outJson->msg = "ERROR";
            // }

        }else if(time() <= strtotime($data['expiration_time'])){
            unset($data['id']);
            $outJson->code = 0;
            $outJson->msg = "成功";
            $outJson->data = $data;
        }else{
            $outJson->code = 40005;
            $outJson->msg = "账号已过期，时间：".$data['expiration_time'];

           

        }
        echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
    }
}



?>