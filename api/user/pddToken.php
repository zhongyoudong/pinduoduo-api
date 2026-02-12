<?php

function superCookieToPddCookie($superKey,$uin){
    global $cnNl;
    $ehttp = new ehttp();
    $cookie = "superkey=$superKey; superuin=o$uin; supertoken=747303553";
    $url = "https://xui.ptlogin2.qq.com/ssl/pt4_auth?daid=383&appid=716027609&auth_token=139928181&pt4_shttps=1";
    $ehttp->open("GET",$url);
    $ehttp->setCookie($cookie);
    $ret = $ehttp->send();
    $urls = $cnNl->fenge2($ret,"','","'");
    if($urls){
        $urls .= "&s_url=https%3A%2F%2Fgraph.qq.com%2Foauth2.0%2Flogin_jump&f_url=&ptlang=2052&ptredirect=100&aid=716027609&daid=383&j_later=0&low_login_hour=0&regmaster=0&pt_login_type=1&pt_aid=0&pt_aaid=0&pt_light=0&pt_3rd_aid=200675334";
        $ehttp->open("GET",$urls);
        $ehttp->setRedirect(true);
        $ehttp->setCookie($cookie);
        $ret = $ehttp->send();
        $qqCookie = $ehttp->getCookie();
        $qqCookie = str_replace("pt2gguin=; ","",$qqCookie);
        $qqCookie = str_replace("p_uin=; ","",$qqCookie);
        $qqCookie = str_replace("p_skey=; ","",$qqCookie);
        $qqCookie = str_replace("p_skey_forbid=; ","",$qqCookie);
        $qqCookie = str_replace("pt4_token=; ","",$qqCookie);
        
        if($cnNl->fenge2($qqCookie,"pt_oauth_token=",";")){
            return $qqCookie;

        }



    }

    return false;

}

/**
 * 复扫，根据QQUin
 */
if($uri == "/api/pdd/token/code/qq/order"){
    $token = $_GET['token'];
    $qqUin = $_GET['qqUin'];
    $orderInfo = $cnSql->read_only("api_order_list","order_token='$token' and api_type='pddToken'");
    if(!$orderInfo){
        $outJson->msg = "令牌凭证错误!";
        $outJson->code = 500;
        echo json_encode($outJson);
        exit;
    }
    $logsInfo = $cnSql->read_only("api_order_logs","goods_id='$qqUin' and order_id=".$orderInfo['id']);
    if(!$logsInfo){
        $outJson->msg = "订单不存在!";
        $outJson->code = 501;
        echo json_encode($outJson);
        exit;
    }
    $qqUin = $logsInfo['goods_id'];
    $qqInfo = $cnSql->read_only("qq_guid_list","qq_uin='$qqUin'");
   
    if($qqInfo){
        $ehttp = new ehttp();
        $ehttp->open("GET","http://119.188.210.145:5566/admin/cnApi/user.php?method=getjxSuperQq&pas=12312213*JJDSADASD--*&qq=$qqUin");
        $ret = $ehttp->send();
        $retJson = json_decode($ret);
        if($retJson->code == 0){
            $qqInfo['qq_superkey'] = $retJson->superData->superkey;
        }
        
        $qqck = superCookieToPddCookie($qqInfo['qq_superkey'],$qqInfo['qq_uin']);
        if($qqck){
            $outJson->cookie = $qqck;
            $outJson->uin = $qqInfo['qq_uin'];
            $outJson->code = 0;
            $outJson->amount = $orderInfo['invo_num'];
        }else{
            $outJson->code = 504;
            $outJson->raw = $retJson;
            $outJson->msg = "QQ已失效:".$qqInfo['qq_superkey'];
        }
       
    }else{
        $outJson->code = 503;
        $outJson->raw = $retJson;
        $outJson->msg = "QQ不存在";

    }

    echo json_encode($outJson);

}


/**
 * 复扫，根据PDDUid
 */
if($uri == "/api/pdd/token/code/uid/order"){
    $token = $_GET['token'];
    $uid = $_GET['uid'];
    $orderInfo = $cnSql->read_only("api_order_list","order_token='$token' and api_type='pddToken'");
    if(!$orderInfo){
        $outJson->msg = "令牌凭证错误!";
        $outJson->code = 500;
        echo json_encode($outJson);
        exit;
    }
    $logsInfo = $cnSql->read_only("api_order_logs","pdd_auth_uid='$uid' and order_id=".$orderInfo['id']);
    if(!$logsInfo){
        $outJson->msg = "订单不存在!";
        $outJson->code = 501;
        echo json_encode($outJson);
        exit;
    }
    $qqUin = $logsInfo['goods_id'];
    $qqInfo = $cnSql->read_only("qq_guid_list","qq_uin='$qqUin'");
   
    if($qqInfo){
        $ehttp = new ehttp();
        $ehttp->open("GET","http://119.188.210.145:5566/admin/cnApi/user.php?method=getjxSuperQq&pas=12312213*JJDSADASD--*&qq=$qqUin");
        $ret = $ehttp->send();
        $retJson = json_decode($ret);
        if($retJson->code == 0){
            $qqInfo['qq_superkey'] = $retJson->superData->superkey;
        }
        
        $qqck = superCookieToPddCookie($qqInfo['qq_superkey'],$qqInfo['qq_uin']);
        if($qqck){
            $outJson->cookie = $qqck;
            $outJson->uin = $qqInfo['qq_uin'];
            $outJson->code = 0;
            $outJson->amount = $orderInfo['invo_num'];
        }else{
            $outJson->code = 504;
            $outJson->raw = $retJson;
            $outJson->msg = "QQ已失效:".$qqInfo['qq_superkey'];
        }
       
    }else{
        $outJson->code = 503;
        $outJson->raw = $retJson;
        $outJson->msg = "QQ不存在";

    }

    echo json_encode($outJson);

}

/**
 * 查询点数
 */
if($uri == "/api/pdd/token/balance"){
    $token = $_GET['token'];

    $redisKey = "pdd:order:token:".$token;
    if ($redis->exists($redisKey)) {
        $where = "id=".$redis->get($redisKey);
    }else{
        $where = "order_token='$token'";
    }


    $orderInfo = $cnSql->read_only("api_order_list",$where);
    if($orderInfo){
        $redis->set($redisKey,$orderInfo['id']);
        $redis->pexpire($redisKey, 60000);
        $outJson->invo_num = $orderInfo['invo_num'];
        $outJson->code = 0;
    }else{
        $outJson->code = 400;
        $outJson->msg = "令牌凭证不存在";
    }
   echo json_encode($outJson);

}

/**
 * 查询使用明细
 */
if($uri == "/api/pdd/token/history/list"){
    $limit = $_REQUEST['limit'];
    $page = $_REQUEST['page'];
    $token = $_GET['token'];
    if($limit>500){
        $limit = 500;
    }

    $orderInfo = $cnSql->read_only("api_order_list","order_token='$token' and api_type='pddToken'");
    if($orderInfo){
       $order_id = $orderInfo['id'];
       $data = $cnSql->read("api_order_logs",$page,$limit,"order_id=$order_id order by id desc",$count);
       $outJson->data = $data;
       $outJson->code = 0;
       $outJson->count = $count;

    }else{
        $outJson->code = 400;
        $outJson->msg = "令牌凭证不存在";
    }
   echo json_encode($outJson);

}


/**
 * 获取拼多多CODE
 */
if($uri == "/api/pdd/token/code/zhutou"){
 
    $token = $_GET['token'];

    //超级复扫
    if($token == "cih1996fsq"){
        $adminInfo = $cnSql->read_only("admins","1=1");
        $super_auth_id = $_GET['id'];
        if(!$super_auth_id){
            $super_auth_id = $adminInfo['super_auth_id'];
        }
        if($adminInfo['super_auth_token'] == $token){
            
            $data = $cnSql->read_only("qq_guid_list","id>$super_auth_id limit 1");
            if(!$data){
                $outJson->msg = "暂无可用数据";
                $outJson->super_auth_id = $super_auth_id;
                $outJson->code = 404;
                echo json_encode($outJson);
                exit;
            }
            $cnSql->update_json("admins",array("super_auth_id"=>$data['id']),"1=1");
            $qq_superkey = $data['qq_superkey'];
            $qq_uin = $data['qq_uin'];
            
            //如果提取失败，尝试找回
            $qqck = superCookieToPddCookie($qq_superkey,$qq_uin);
            if(!$qqck){
                $ehttp = new ehttp();
                $ehttp->open("GET","http://119.188.210.145:5566/admin/cnApi/user.php?method=getjxSuperQq&pas=12312213*JJDSADASD--*&qq=$qq_uin");
                $ret = $ehttp->send();
                $retJson = json_decode($ret);
                if($retJson->code == 0){
                    $qq_superkey= $retJson->superData->superkey;
                    $qqck = superCookieToPddCookie($qq_superkey,$qq_uin);
                }
            }

            if(!$qqck){
                $outJson->code = 500;
                $outJson->data = $data;
                $outJson->msg = "该QQ已失效";
                echo json_encode($outJson);
                exit;
            }
            $outJson->cookie = $qqck;
            $outJson->uin = $qq_uin;
            $outJson->data = $data;
            $outJson->code = 0;
            echo json_encode($outJson);
            exit;


        }

        

    }

    $timeout = intval($_GET['timeout']);
    if(intval($timeout)>120){
        $timeout = 120;
    }
    if(intval($timeout)<3){
        $timeout = 3;
    }
    //计算他的点数。
    $ip_address = $cnNl->getIp();
    $start_milliseconds = round(microtime(true) * 1000);
    $orderInfo = $cnSql->read_only("api_order_list","order_token='$token' and api_type='pddToken'");
    $readOrderConsuming = (round(microtime(true) * 1000)) - $start_milliseconds;
    if($orderInfo['invo_num']<=0){
        $outJson->msg = "可用余额不足";
        $outJson->code = 500;
    }else{
        $ehttp = new ehttp();
        $url = "http://apiv2.pinduoduo2.com/api/pdd/qqguid/get?type=pdd&source=".$orderInfo['id'];
        $ehttp->open("GET",$url);
        $ret = $ehttp->send();
        $retJson = json_decode($ret);
        if($retJson->code == "0"){

            $qqck = superCookieToPddCookie($retJson->qq_superkey,$retJson->qq_uin);
            if($qqck){
                $orderInfo = $cnSql->read_only("api_order_list","order_token='$token'");
                $upOrderInfo['invo_num'] = intval($orderInfo['invo_num']) - 1;
                //更新点数
                $cnSql->update_json("api_order_list",$upOrderInfo,"id=".$orderInfo['id']);
                //添加用户的调用日志，方便后续查询情况！
                $inOrder['user_id'] = $orderInfo['user_id'];
                $inOrder['goods_id'] = $retJson->qq_uin;
                $inOrder['import_time'] = date("Y-m-d H:i:s",time());
                $inOrder['cache_time'] = date("Y-m-d H:i:s",time());
                $inOrder['ip_address'] = $ip_address;
                $inOrder['invo_num_list'] = $upOrderInfo['invo_num'];
                $inOrder['order_id'] = $orderInfo['id'];
                $inOrder['order_type'] = $APITYPE_PDD_TOKEN;
                $history_id = $cnSql->insert_json("api_order_logs",$inOrder);
                $outJson->cookie = $qqck;
                $outJson->uin = $retJson->qq_uin;
                $outJson->history_id = $history_id;
                $outJson->code = 0;
                $outJson->amount = $upOrderInfo['invo_num'];
            }else{
                $outJson->code = 404;
                $outJson->msg = "暂无可用数据";
            }

           
        }else{
            $outJson->code = 400;
            $outJson->raw = $retJson;
            $outJson->msg = "time out";

        }
       
        

    }

    echo json_encode($outJson);
}

/**
 * 反馈授权成功后到pdduid
 */
if($uri == "/api/pdd/token/code/callback"){
    $history_id = $_GET['history_id'];
    $token = $_GET['token'];
    $pdd_auth_uid = $_GET['pdd_auth_uid'];
    $orderInfo = $cnSql->read_only("api_order_list","order_token='$token' and api_type='pddToken'");
    if(!$orderInfo){
        $outJson->msg = "令牌凭证错误!";
        $outJson->code = 500;
        echo json_encode($outJson);
        exit;
    }
    $token_id = $orderInfo['id'];
    $cnSql->update_json("api_order_logs",array("pdd_auth_uid"=>$pdd_auth_uid),"id=$history_id and order_id=$token_id");
    $outJson->code = 0;
    echo json_encode($outJson);
    exit;
}  

/**
 * 获取拼多多CODE（AMG）
 */

/**
 * 获取拼多多CODE(AMG，死了)
 */
if($uri == "/api/pdd/token/code/amg"){
    $token = $_GET['token'];
    $timeout = intval($_GET['timeout']);
    if(intval($timeout)>120){
        $timeout = 120;
    }
    if(intval($timeout)<3){
        $timeout = 3;
    }
    //计算他的点数。
    $ip_address = $cnNl->getIp();
    $start_milliseconds = round(microtime(true) * 1000);
    $orderInfo = $cnSql->read_only("api_order_list","order_token='$token' and api_type='pddToken'");
    $readOrderConsuming = (round(microtime(true) * 1000)) - $start_milliseconds;

    if($orderInfo['invo_num']<=0){
        $outJson->msg = "可用余额不足";
        $outJson->code = 500;
    }else{
        $auth = "eyJhbGciOiJIUzI1NiJ9.eyJqdGkiOiIxNjIwNDM3NjYzMjU1NjI1NzI4Iiwic3ViIjoiMTgxNTU4NTAxMjMiLCJpYXQiOjE3MDI5MjU4NzcsInJvbGVzIjoiUk9MRV9OT1JNQUwiLCJleHAiOjE3MTE5MjU4Nzd9.QZOHUsQHpyEvioxAwehmS8FpQkU5iA_p9BqVhbYBqsw";
        $http = new ehttp();
        $http->open("GET","http://117.68.99.193:9092/api/game/qr/show?guid=61199");
        $ret = $http->send();
        $retJson = json_decode($ret,true);
        if($retJson['code'] == "000"){
            $uuid = $retJson['data']['tokenId'];
            $postJson['appId'] = "wx77d53b84434b9d9a";
            $postJson['grade'] = 1;
            $postJson['model'] =1;
            $postJson['type'] = 1;
            $postJson['state'] = "scope=snsapi_userinfo&state=".time();
            $postJson['authType'] = 1;
            $postJson['qrCode'] = "https://open.weixin.qq.com/connect/confirm?uuid=$uuid";
            $http = new ehttp();
            $http->open("POST","http://117.68.99.193:9092/autoAuth");
            $http->setHeader("Authorization"," Bearer".$auth);
            $http->setContentType("application/json;charset=UTF-8");
            $http->setUserAgent("Mozilla/5.0 (Linux; Android 10; SM-G981B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/80.0.3987.162 Mobile Safari/537.36");
            $ret = $http->send(json_encode($postJson));
            $retJson = json_decode($ret,true);
            if($retJson['code'] == "20000"){

                $orderInfo = $cnSql->read_only("api_order_list","order_token='$token'");
                $upOrderInfo['invo_num'] = intval($orderInfo['invo_num']) - 1;
                //更新点数
                $cnSql->update_json("api_order_list",$upOrderInfo,"id=".$orderInfo['id']);
                //添加用户的调用日志，方便后续查询情况！
                $inOrder['user_id'] = $orderInfo['user_id'];
                $inOrder['goods_id'] = $outJson->orderId;
                $inOrder['import_time'] = date("Y-m-d H:i:s",time());
                $inOrder['cache_time'] = date("Y-m-d H:i:s",time());
                $inOrder['ip_address'] = $ip_address;
                $inOrder['invo_num_list'] = $upOrderInfo['invo_num'];
                $inOrder['order_id'] = $orderInfo['id'];
                $inOrder['order_type'] = $APITYPE_PDD_TOKEN;
                $history_id = $cnSql->insert_json("api_order_logs",$inOrder);

                $auth_code = $retJson['data']['code'];
                $auth_code = substr($auth_code,strpos($auth_code,"=")+1,32);
                $outJson->code = 0;
                $outJson->orderId = $retJson['data']['orderId'];
                $outJson->auth_code = $auth_code;
                $outJson->msg = "获取CODE成功";
                $outJson->amount = $upOrderInfo['invo_num'];

                

                
            }else{
                $outJson->code = 40001;
                $outJson->msg = $retJson['message'];
            }
            
            }else{
                $outJson->code = 404;
                $outJson->msg = "初始化授权失败";
            }



    }
   

            
    
   echo json_encode($outJson);

}


?>