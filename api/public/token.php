<?php

#上传token到公共数据库
if($uri == "add_token"){
    $data = $_POST['data'];
    $token_type = $_GET['token_type'];
    $arr = explode("|",$data);
    $success = 0;
    for($i=0;$i<count($arr);$i++){
        $token = $arr[$i];
        if($token != ""){
            $inDat['token_type'] = $token_type;
            $inDat['pdd_token'] = $token;
            $cnSql->insert_json("token_list",$inDat);
            $success = $success + 1;
        }
    }
    $outJson->code = 0;
    $outJson->msg = "成功上传".$success."条数据";
    echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
}

#解析号获取
if($uri == "/api/public/token/invoke/get"){
    $limit = $redis->incr("pdd:invoke:index");
    $data = $cnSql->custom("select * from pdd_token_all where invoke=1 and pdd_unline=0 limit $limit,1",true);
    if($data){
        $outJson->code = 0;
        $outJson->index = $limit;
        $outJson->data = $data;
        $outJson->msg = "成功获取";
    }else{
        $outJson->code = 500;
        $outJson->index = $limit;
        $outJson->msg = "获取失败";
        $redis->set("pdd:invoke:index",0);
    }
    echo json_encode($outJson);

}

#将没有设置UA的小号进行UA赋值
if($uri == "/api/public/token/ua/reset"){
    $data = $cnSql->read("pdd_token_all",1,500,"pdd_ua_type is NULL and pdd_unline=0",$count);
    for($i=0;$i<count($data);$i++){
        $pdd_ua = $data[$i]['pdd_ua'];
        $pdd_ua_type = null;
        if(strpos($pdd_ua,"QQTheme")>0){
            $pdd_ua_type = "QQ";
        }
        if(strpos($pdd_ua,"MicroMessenge")>0){
            $pdd_ua_type = "WX";
        }
        if(strpos($pdd_ua,"com.xunmeng.pinduoduo")>0){
            $pdd_ua_type = "APP";
        }
    
        if(!$pdd_ua_type){
            $pdd_ua_type = "WEB";
        }
    
        $up['pdd_ua_type'] = $pdd_ua_type;
        $cnSql->update_json("pdd_token_all",$up,"id=".$data[$i]['id']);
        $updateCount = $updateCount + 1;
        $new[$i]['pdd_uid'] = $data[$i]['pdd_uid'];
        $new[$i]['pdd_ua_type'] = $pdd_ua_type;
    }
    $notUpdateUa = $cnSql->total("pdd_token_all","pdd_ua_type is NULL and pdd_unline=0");
    $outJson->notUpdateUa = $notUpdateUa;
    $outJson->updateCount = $updateCount;
    $outJson->data = $new;
    echo json_encode($outJson);

}


#小号导入，并设置占用时间，防止二次获取！
if($uri == "/api/public/token/import/one"){
    $pdd_token = $_GET['pdd_token'];
    $pdd_uid = $_GET['pdd_uid'];
    $pdd_ua = $_GET['pdd_ua'];
    $day = intval($_GET['day']);
    $order_id = $_GET['order_id'];
    if($order_id){
        $orderInfo = $cnSql->read_only("api_order_list","order_token='$order_id'");
        if($orderInfo){
            $inDat['order_id'] = $orderInfo['id'];
        }
    }
    
    if($day < 3){
        $day = 3;
    }

    $inDat['pdd_token'] = $pdd_token;
    $inDat['pdd_uid'] = $pdd_uid;
    $inDat['source'] = $_GET['source'];
    $inDat['is_new'] = $_GET['is_new'];
    
    
    if(strpos($pdd_ua,"QQTheme")>0){
        $pdd_ua_type = "QQ";
    }
    if(strpos($pdd_ua,"MicroMessenge")>0){
        $pdd_ua_type = "WX";
    }
    if(strpos($pdd_ua,"com.xunmeng.pinduoduo")>0){
        $pdd_ua_type = "APP";
    }

    if(!$pdd_ua_type){
        $pdd_ua_type = "WEB";
    }

    $inDat['pdd_ua_type'] = $pdd_ua_type;

    $ehttp = new ehttp();
    $ehttp->open("GET","http://apiv2.yangkeduo.com/api/galilei/refresh/token?pdduid=$pdd_uid");
    $ehttp->setUserAgent($pdd_ua);
    $ehttp->setHeader("AccessToken",$pdd_token);
    $ehttp->setContentType("application/json");
    $dat = $ehttp->send();
    $retJson = json_decode($dat);

    if($retJson->uid){
        $uid = $retJson->uid;
        $token = $retJson->access_token;
        $inDat['expiration_time'] = date("Y-m-d H:i:s",time()+$day*86400);
        $inDat['lock_time'] = date("Y-m-d H:i:s",time());
        $inDat['import_time'] = date("Y-m-d H:i:s",time());
        $inDat['check_time'] = date("Y-m-d H:i:s",time());
        $inDat['update_time'] = date("Y-m-d H:i:s",time());
        $inDat['is_new'] = 1;
        $inDat['pdd_token'] = $token;
        $inDat['pdd_uid'] = $uid;
        $inDat['pdd_ua'] = $pdd_ua;
        //如果token已经刷新成功，则写入更新时间
        if($pdd_token != $token){
            $inDat['update_time'] = date("Y-m-d H:i:s",time());
        }else{
            $inDat['update_time'] = "0000-00-00 00:00:00";
        }
        $sql_id = $cnSql->insert_json("pdd_token_all",$inDat,true);
        if($sql_id > 0){
            //新导入
            $sig = md5($sql_id."pdd".$uid.rand(1000,9999).time());
            $uuid = dechex($sql_id)."-".$uid."-".$sig;
            $cnSql->update_json("pdd_token_all",array("uuid"=>$uuid),"id=$sql_id");
            $outJson->code = 0;
            $outJson->uuid = $uuid;
            $outJson->id = $sql_id;
            $outJson->msg = "导入成功";
        }else{
            $inDat['pdd_unline'] = 0;
            $tokenInfo = $cnSql->read_only("pdd_token_all","pdd_uid=$uid");
            $sql_id = $tokenInfo['id'];
            $uid = $tokenInfo['pdd_uid'];
            $outJson->code = 500;
            
            unset($inDat['import_time']);
            //重复导入，检测是否存在uuid且是否已过期，UUID过期后，在会重新设置过期信息导入
            if(time() > strtotime($tokenInfo['expiration_time'])){
                $inDat['export_num'] = intval($tokenInfo['export_num']) + 1;
                $sig = md5($sql_id."pdd".$uid.rand(1000,9999).time());
                $uuid = dechex($sql_id)."-".$uid."-".$sig;
                $inDat['uuid'] = $uuid;
                $outJson->msg = "新更新导入:".$uid;
            }else{
                //原有uuid未过期，不更新锁定及到期时间，用原有uuid
                unset($inDat['lock_time']);
                unset($inDat['expiration_time']);
                $uuid = $tokenInfo['uuid'];
                $outJson->msg = "原更新导入";
            }

            $outJson->id = $sql_id;
            $outJson->uuid = $uuid;
            
            
            $cnSql->update_json("pdd_token_all",$inDat,"pdd_uid=$uid");
        }
    }else if($retJson->error_code == 40001){
        $outJson->code = 404;
        $outJson->raw = $retJson;
        $outJson->msg = "导入失败，token失效";
        $outJson->pdd_token = $pdd_token;
    }else{
        $outJson->code = 502;
        $outJson->raw = $retJson;
        $outJson->msg = "服务调用失败";
        $outJson->pdd_token = $pdd_token;
    }
   
    
    echo json_encode($outJson);
}


#获取已失效账号
if($uri == "/api/public/token/unline"){
    $start_id = $_GET['start_id'];
    $data = $cnSql->custom("SELECT * FROM pdd_token_all where pdd_unline=1 and id>$start_id limit 0,50",true);
    $outJson->code = 0;
    $outJson->data = $data;
    echo json_encode($outJson);
}


/**按序号获取一个token账号 */
if($uri == "/api/public/get/token/index"){
    $index = $_GET['index'];
    $data = $cnSql->custom("SELECT * FROM pdd_token_all where pdd_unline=0 limit $index,1",true);
    $outJson->code = 0;
    $outJson->data = $data;
    echo json_encode($outJson);
}



#小号导入
if($uri == "/api/public/token/import/haonanren"){
    $pdd_token = $_GET['pdd_token'];
    $pdd_uid = $_GET['pdd_uid'];
    $pdd_ua = $_GET['pdd_ua'];
    $inDat['pdd_token'] = $pdd_token;
    $inDat['pdd_uid'] = $pdd_uid;
    $inDat['source'] = "好男人";
    $ehttp = new ehttp();
    $ehttp->open("GET","http://apiv2.yangkeduo.com/api/galilei/refresh/token?pdduid=$pdd_uid");
    $ehttp->setUserAgent($pdd_ua);
    $ehttp->setHeader("AccessToken",$pdd_token);
    $ehttp->setContentType("application/json");
    $dat = $ehttp->send();
    $retJson = json_decode($dat);
    if($retJson->uid){
        $uid = $retJson->uid;
        $token = $retJson->access_token;
        $inDat['import_time'] = date("Y-m-d H:i:s",time());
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
        if($sql_id > 0){
            $outJson->code = 0;
            $outJson->msg = "导入成功";
        }else{
            $outJson->code = 500;
            $outJson->msg = "导入失败，重复导入";
            unset($inDat['import_time']);
            $cnSql->update_json("pdd_token_all",$inDat,"pdd_uid=$uid");
        }
    }else{
        $outJson->code = 501;
        $outJson->msg = "导入失败，token失效";
        $outJson->pdd_token = $pdd_token;
    }
   
    
    echo json_encode($outJson);
}



/**
 * 统计商户调用
 */
if($uri == "/api/public/token/mall/statis/list"){
    $where = "CURDATE()";
    $sql = "SELECT a.token_id, COUNT(*) AS analyCount,o.user_id FROM api_goods_cache AS a INNER JOIN api_order_list AS o ON a.token_id = o.id WHERE a.cache = 1 AND DATE(a.import_time) = $where GROUP BY a.token_id ORDER BY analyCount DESC limit 5";
    $ret = $cnSql->custom($sql,true);   
    $outJson->data = $ret;
    $outJson->code = 0;

    echo json_encode($outJson);
}


/**
 * 统计近15个小时解析量
 */
if($uri == "/api/public/mall/analytics/statis/15hour/list"){
    $sql = "SELECT DATE_FORMAT(cache_time, '%Y-%m-%d %H:00:00') as hour_start,COUNT(*) as count FROM api_goods_cache WHERE cache_time > DATE_SUB(NOW(), INTERVAL 15 HOUR) AND cache_time < DATE_SUB(NOW(), INTERVAL 1 HOUR) GROUP BY hour_start ORDER BY hour_start DESC";
    $ret = $cnSql->custom($sql,true);   
    $outJson->data = $ret;
    $outJson->code = 0;

    echo json_encode($outJson);
}

/**
 * 统计近15个小时解析量
 */
if($uri == "/api/public/mall/analytics/statis/7day/list"){
    $sql = "SELECT DATE(cache_time) as date, COUNT(*) as count FROM api_goods_cache WHERE cache_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND cache_time < CURDATE() GROUP BY DATE(cache_time) ORDER BY DATE(cache_time) DESC";
    $ret = $cnSql->custom($sql,true);   
    $outJson->data = $ret;
    $outJson->code = 0;

    echo json_encode($outJson);
}




?>