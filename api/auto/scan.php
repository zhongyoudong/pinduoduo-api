<?php

#立即尝试重置token
if($uri == "/api/auto/test/update"){
    $uid = $_GET['uid'];
    $data = $cnSql->read_only("pdd_token_all","pdd_uid=$uid");
    if($data == null){
        $outJson->code = 400;
        $outJson->msg = "ERROR";
    }else{
        $pdd_token = $data['pdd_token'];
        $pdd_ua = $data['pdd_ua'];
        $pdd_uid = $data['pdd_uid'];
        $sql_id = $data['id'];
        $ehttp = new ehttp();
        $ehttp->open("GET","http://apiv2.yangkeduo.com/api/galilei/refresh/token?pdduid=$pdd_uid");
        $ehttp->setUserAgent($pdd_ua);
        $ehttp->setHeader("AccessToken",$pdd_token);
        $ehttp->setContentType("application/json");
        $dat = $ehttp->send();
        $retJson = json_decode($dat);
        $errorr_code = $retJson->error_code;
        if($retJson->uid){
            $uid = $retJson->uid;
            $token = $retJson->access_token;
            $inDat['check_time'] = date("Y-m-d H:i:s",time());
            $inDat['pdd_token'] = $token;
            $inDat['pdd_uid'] = $uid;
            $inDat['pdd_ua'] = $pdd_ua;
            if($pdd_token != $token){
                $inDat['update_time'] = date("Y-m-d H:i:s",time());
                $outJson->code = 0;
                $outJson->msg = "UPDATE SUCCESS";
                $outJson->data = $data;
                $outJson->new_token = $token;
            }else{
                $outJson->code = 100;
                $outJson->msg = "NOT UPDATE";
                $outJson->data = $data;
            }
            $cnSql->update_json("pdd_token_all",$inDat,"id=$sql_id");
        }else{
            $outJson->code = 500;
            $outJson->data = $retJson;
            $outJson->msg = "error";
        }
        

    }
    echo json_encode($outJson);
}

#统计当日扫描速度
if($uri == "/api/auto/scan/statis"){
    $redis = new Redis();
    $redis->pconnect("127.0.0.1", 6379, 0, NULL, 0, 0);
    $wait_scan_count = $cnSql->custom("SELECT count(id) as wait_scan_count FROM pdd_token_all where  date_sub(now(), interval -4 day) > update_time and check_time< date_sub(now(), interval 8 hour) and pdd_unline=0",true)[0]['wait_scan_count'];

    $redis_scan_count_name = date("Y-m-d",time())."_scan_total";
    $redis_scan_unline_name = date("Y-m-d",time())."_scan_unline";
    $redis_scan_update_name = date("Y-m-d",time())."_scan_update";
    //获取出当日扫描数量
    $redis_scan_count_value = $redis->get($redis_scan_count_name);
    if(!$redis_scan_count_value){
        $redis_scan_count_value = 0;
    }

    //获取当日扫描出掉线数量
    $redis_scan_unline_value = $redis->get($redis_scan_unline_name);
    if(!$redis_scan_unline_value){
        $redis_scan_unline_value = 0;
    }

    //获取当日扫描出更新成功数量
    $redis_scan_update_value = $redis->get($redis_scan_update_name);
    if(!$redis_scan_update_value){
        $redis_scan_update_value = 0;
    }


    $outJson->scan_count = $redis_scan_count_value;
    $outJson->scan_unline = $redis_scan_unline_value;
    $outJson->scan_update = $redis_scan_update_value;
    $outJson->wait_scan_count = $wait_scan_count;
    $outJson->code = 0;

    echo json_encode($outJson);
}

#获取需要转换更新的token数据
if($uri == "/api/auto/need/scan"){
    $data = $cnSql->custom("SELECT id,pdd_token,pdd_ua,pdd_uid,coupon_time FROM pdd_token_all where date_sub(now(), interval -3 day) > update_time and check_time< date_sub(now(), interval 5 hour) and pdd_unline=0 limit 0,1000 ",true);
    
    // 处理 scan_coupon 字段
    for($i=0; $i<count($data); $i++){
        $coupon_time = $data[$i]['coupon_time'];
        // 如果 coupon_time 为空或距离现在超过3天，则 scan_coupon = 1
        if(empty($coupon_time) || strtotime($coupon_time) < strtotime("-3 days")){
            $data[$i]['scan_coupon'] = 1;
        }else{
            $data[$i]['scan_coupon'] = 0;
        }
    }
    
    $outJson->data = $data;
    echo json_encode($outJson);
}

#提交转换后的新token数据
if($uri == "/api/auto/scan/result"){
    $retJson = json_decode(file_get_contents("php://input"),true);
    $sql_id = intval($retJson['id']);
    if($sql_id>0){
        $state = $retJson['state'];
        $token = $retJson['tk'];
        $upDat['check_time'] = date("Y-m-d H:i:s",time());

        $outJson->state = $state;
        $outJson->code = 0;
        $outJson->token = $token;
        $outJson->sql_id = $sql_id;

        //转换成功
        if($state == "1"){
            $upDat['pdd_token'] = $token;
            $upDat['update_time'] = date("Y-m-d H:i:s",time());
            $cnSql->update_json("pdd_token_all",$upDat,"id=$sql_id");
            try {
                $redis = new Redis();
                if($redis->pconnect("127.0.0.1", 6379, 0, NULL, 0, 0)){
                    $redis_scan_update_name = date("Y-m-d",time())."_scan_update";
                    $redis->incr($redis_scan_update_name);
                }
            } catch (Exception $e) {
                $outJson->code = 500;
                $outJson->msg = $e->getMessage();
            }
        }
        //无需转换
        if($state == "2"){
            //只更新检查时间
            $cnSql->update_json("pdd_token_all",$upDat,"id=$sql_id");
        }
        //账号离线
        if($state == "3"){
            $upDat['pdd_unline'] = 1;
            $cnSql->update_json("pdd_token_all",$upDat,"id=$sql_id");
            try {
                $redis = new Redis();
                if($redis->pconnect("127.0.0.1", 6379, 0, NULL, 0, 0)){
                $redis_scan_unline_name = date("Y-m-d",time())."_scan_unline";
                    $redis->incr($redis_scan_unline_name);
                }
            } catch (Exception $e) {
                $outJson->code = 500;
                $outJson->msg = $e->getMessage();
            }
        }

    }else{
        $outJson->code = 404;
        $outJson->msg = "not sqlId";
    }
    
    try {
        $redis = new Redis();
        if($redis->pconnect("127.0.0.1", 6379, 0, NULL, 0, 0)){
            $redis_scan_count_name = date("Y-m-d",time())."_scan_total";
            $redis->incr($redis_scan_count_name);
        }
    } catch (Exception $e) {
        $outJson->code = 500;
        $outJson->msg = $e->getMessage();
    }

    echo json_encode($outJson);
}


#更新检查token数据
if($uri == "/api/auto/scan/check2"){
    ini_set('max_execution_time', 0);
    ini_set("max_input_time",0);
    $redis = new Redis();
    $redis->pconnect("127.0.0.1", 6379, 0, NULL, 0, 0);
    $redis_scan_count_name = date("Y-m-d",time())."_scan_total";
    $redis_scan_unline_name = date("Y-m-d",time())."_scan_unline";
    $redis_scan_update_name = date("Y-m-d",time())."_scan_update";
    //获取出当日总扫描数量
    $redis_scan_count_value = $redis->get($redis_scan_count_name);
    if(!$redis_scan_count_value){
        $redis_scan_count_value = 0;
    }

    //获取当日扫描总掉线数量
    $redis_scan_unline_value = $redis->get($redis_scan_unline_name);
    if(!$redis_scan_unline_value){
        $redis_scan_unline_value = 0;
    }

    //获取当日扫描总转换成功数量
    $redis_scan_update_value = $redis->get($redis_scan_update_name);
    if(!$redis_scan_update_value){
        $redis_scan_update_value = 0;
    }

    $refresh_success = 0;
    $scan_success = 0;
    $offline = 0;
    //转换时间大于3天，且检查时间大于5小时的数据，且没有掉线的数据
    $start = (round(microtime(true) * 1000));
    $wait_scan_count = $cnSql->custom("SELECT count(id) as wait_scan_count FROM pdd_token_all where  date_sub(now(), interval -4 day) > update_time and check_time< date_sub(now(), interval 8 hour) and pdd_unline=0",true)[0]['wait_scan_count'];
    
    $data = $cnSql->custom("SELECT id,pdd_token,pdd_ua,pdd_uid FROM pdd_token_all where date_sub(now(), interval -4 day) > update_time and check_time< date_sub(now(), interval 8 hour) and pdd_unline=0 limit 0,800 ",true);
    $outJson->readTime = (round(microtime(true) * 1000)) - $start;
    $start_id = $data[0]['id'];
    $outJson->total = count($data);
    for($i=0;$i<count($data);$i++){
        $pdd_token = $data[$i]['pdd_token'];
        $pdd_ua = $data[$i]['pdd_ua'];
        $pdd_uid = $data[$i]['pdd_uid'];
        $sql_id = $data[$i]['id'];
        $ehttp = new ehttp();
        $ehttp->open("GET","http://apiv2.yangkeduo.com/api/galilei/refresh/token?pdduid=$pdd_uid");
        $ehttp->setUserAgent($pdd_ua);
        $ehttp->setHeader("AccessToken",$pdd_token);
        $ehttp->setContentType("application/json");
        $dat = $ehttp->send();
        $retJson = json_decode($dat);
        $errorr_code = $retJson->error_code;
        if($retJson->uid){
            $uid = $retJson->uid;
            $token = $retJson->access_token;
            $inDat['check_time'] = date("Y-m-d H:i:s",time());
            $inDat['pdd_token'] = $token;
            $inDat['pdd_uid'] = $uid;
            $inDat['pdd_ua'] = $pdd_ua;
            if($pdd_token != $token){
                $inDat['update_time'] = date("Y-m-d H:i:s",time());
                $refresh_success = $refresh_success + 1;
                $redis_scan_update_value = $redis_scan_update_value + 1;
            }
            $cnSql->update_json("pdd_token_all",$inDat,"id=$sql_id");
            $scan_success=$scan_success+1;
            
        }else if($errorr_code == 40001){
            $redis_scan_unline_value = $redis_scan_unline_value + 1;
            //$cnSql->delete("pdd_token_all","id=$sql_id");
            $upDat2['pdd_unline'] = 1;
            $upDat2['check_time'] = date("Y-m-d H:i:s",time());
            $cnSql->update_json("pdd_token_all",$upDat2,"id=$sql_id");
            $offline = $offline + 1;
        }else{
            $error_num = $error_num + 1;
        }
        $redis_scan_count_value = $redis_scan_count_value + $scan_success;
    }
    $end_id = $data[$i-1]['id'];
    $redis->set($redis_scan_count_name,$redis_scan_count_value);
    $redis->set($redis_scan_unline_name,$redis_scan_unline_value);
    $redis->set($redis_scan_update_name,$redis_scan_update_value);
    $outJson->code = 0;

    //本次转换成功数量
    $outJson->refresh_success = $refresh_success;

    //本次检测到掉线数量
    $outJson->offline = $offline;

    //本次扫描发生错误
    $outJson->error_num = $error_num;

    //本次累积扫描成功
    $outJson->scan_success = $scan_success;

    //统计还未扫描的数据
    $outJson->wait_scan_count = $wait_scan_count;


    $outJson->start_id = $start_id;
    $outJson->end_id = $end_id;

   
    echo json_encode($outJson);
}


#同时扫描优惠券和号环境（2天1扫）
if($uri == "/api/auto/scan/ohter/get"){
    $data = $cnSql->custom("SELECT * FROM pdd_token_all where ohter_time < date_sub(now(), interval 3 day) and pdd_unline=0 limit 0,50",true);
    $outJson->data = $data;
    $outJson->code = 0;
    $outJson->msg = "SUCCESS";
    echo json_encode($outJson);
}

#获取未扫描账号是否风控的数据
if($uri == "/api/auto/scan/status/get"){
    $data = $cnSql->custom("SELECT * FROM pdd_token_all where is_dead=0 and pdd_unline=0 limit 0,50",true);
    $outJson->data = $data;
    $outJson->code = 0;
    $outJson->msg = "SUCCESS";
    echo json_encode($outJson);
}

#反馈账号风控状态-发消息
if($uri == "/api/public/sendr/text/state"){
    $pdd_uid = $_GET['uid'];
    $state = $_GET['state'];
    $up['sendr_text'] = $state;
    if($pdd_uid){
        $ret =$cnSql->update_json("pdd_token_all",$up,"pdd_uid='$pdd_uid'");

    }
    $outJson->code = 0;
    $outJson->data = $ret;
    $outJson->msg = "SUCCESS";
    echo json_encode($outJson);
}

#反馈账号风控状态-发图片
if($uri == "/api/public/sendr/pic/state"){
    $pdd_uid = $_GET['uid'];
    $state = $_GET['state'];
    $up['sendr_pic'] = $state;
    if($pdd_uid){
        $ret =$cnSql->update_json("pdd_token_all",$up,"pdd_uid='$pdd_uid'");

    }
    $outJson->code = 0;
    $outJson->data = $ret;
    $outJson->msg = "SUCCESS";
    echo json_encode($outJson);
}

#反馈账号风控状态-无痕入口
if($uri == "/api/public/sendr/dead/state"){
    $pdd_uid = $_GET['uid'];
    $state = $_GET['state'];
    $up['is_dead'] = $state;
    if($pdd_uid){
        $ret =$cnSql->update_json("pdd_token_all",$up,"pdd_uid='$pdd_uid'");

    }
    $outJson->code = 0;
    $outJson->data = $ret;
    $outJson->msg = "SUCCESS";
    echo json_encode($outJson);
}

#提交扫描无门槛券结果
if($uri == "/api/auto/scan/ohter/push"){
    $sql_id = intval($_GET['id']);
    if($sql_id>0){
        $upDat['ohter_time'] = date("Y-m-d H:i:s",time());
        $upDat['discount'] = $_GET['price'];
        $cnSql->update_json("pdd_token_all",$upDat,"id=$sql_id");
        echo "SUCCESS";
    }
    
}

#统计未离线和已离线数量
if($uri == "/api/auto/scan/statis/online"){
    $online = $cnSql->custom("SELECT count(id) as online FROM pdd_token_all where pdd_unline=0",true)[0]['online'];
    $unline = $cnSql->custom("SELECT count(id) as unline FROM pdd_token_all where pdd_unline=1",true)[0]['unline'];
    $outJson->online = $online;
    $outJson->unline = $unline;
    echo json_encode($outJson);
}

#全部在线状态
if($uri == "/api/auto/scan/reset/online"){
    $cnSql->custom("UPDATE pdd_token_all set pdd_unline=0");
    echo "SUCCESS";
}

#同时扫描优惠券和号环境（2天1扫）
if($uri == "/api/auto/scan/ohter"){
    $data = $cnSql->custom("SELECT * FROM pdd_token_all where ohter_time < date_sub(now(), interval 3 day) and pdd_unline=0 limit 0,50",true);
    for($i=0;$i<count($data);$i++){
        $pdd_token = $data[$i]['pdd_token'];
        $pdd_ua = $data[$i]['pdd_ua'];
        $pdd_uid = $data[$i]['pdd_uid'];
        $sql_id = $data[$i]['id'];
        $discount = $data[$i]['discount'];

        $quan_price = 0;
        $offset = 0;
        while(true){
            $ehttp = new ehttp();
            $ehttp->open("GET","https://mobile.pinduoduo.com/proxy/api/api/lisbon/query_usable_coupons?pdduid=$pdd_uid&offset=$offset&count=50");
            $ehttp->setUserAgent($pdd_ua);
            $ehttp->setHeader("AccessToken",$pdd_token);
            $ehttp->setContentType("application/json");
            $dat = $ehttp->send();
            $num = count($retJson->coupons);
            $retJson = json_decode($dat);
            $offset = $offset + $num;
            echo $dat."\n\n";
            if($num <=0){
                break;
            }
           
            for($j=0;$j<$num;$j++){
                $display_type = $retJson->coupons[$j]->display_type;
                $discount_param = $retJson->coupons[$j]->discount_param;
                $coupon_id = $retJson->coupons[$j]->coupon_id;
                if($display_type == "1"){
                    $quan_price = $quan_price + intval($discount_param);
                }
                
            }
            
        }

        $upDat['ohter_time'] = date("Y-m-d H:i:s",time());
        $upDat['discount'] = $quan_price;
        $cnSql->update_json("pdd_token_all",$upDat,"id=$sql_id");
     
        
        
        
    }
}


?>