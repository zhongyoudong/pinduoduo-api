<?php



//移除订单凭证
if($uri == "/api/user/order/delete/token"){
    session_start();
    $order_id = $_GET['order_id'];
    $user_id = $_SESSION['userInfo']['id'];
    $now_time = date("Y-m-d H:i:s",time());
    $orderInfo = $cnSql->read_only("api_order_list","id=$order_id and user_id=$user_id and invo_num<=0");
    if($orderInfo == null){
        $outJson->code = 500;
        $outJson->msg = "订单不存在或未到期";
        echo json_encode($outJson);
        exit;
    }
    $cnSql->delete("api_order_list","id=".$orderInfo['id']);
    $outJson->code = 0;
    $outJson->msg = "移除成功";
    echo json_encode($outJson);
}

//重置订单凭证
if($uri == "/api/user/order/reset/token"){
    session_start();
    $order_id = $_GET['order_id'];
    $user_id = $_SESSION['userInfo']['id'];
    $orderInfo = $cnSql->read_only("api_order_list","id=$order_id and user_id=$user_id");
    if($orderInfo == null){
        $outJson->code = 500;
        $outJson->msg = "订单无效";
        echo json_encode($outJson);
        exit;
    }
    $order_token = md5(time().rand(100,999));
    $upDat['order_token'] = $order_token;
    $cnSql->update_json("api_order_list",$upDat,"id=$order_id");
    $outJson->code = 0;
    $outJson->msg = "重置成功";
    echo json_encode($outJson);
}

//开通解析接口
if($uri == "/api/user/order/buy/pdd/sku"){
    session_start();
    $user_id = $_SESSION['userInfo']['id'];
    $userInfo = $cnSql->read_only("users","id=$user_id");
    $buy_num = intval($_GET['num']);
    if($buy_num < 100){
        $outJson->msg = "购买点数至少100次！";
        $outJson->code = 402;
        echo json_encode($outJson);
        exit;
    }
    $buy_price = ($buy_num * (floatval($userInfo['api_amount_pddsku']))) * 100;
    if(intval($buy_price) > intval($userInfo['balance'])){
        $outJson->msg = "余额不足!";
        $outJson->code = 403;
        echo json_encode($outJson);
        exit;
    }

    $order_token = md5(time().rand(100,999));
    $inDat['order_time'] = date("Y-m-d H:i:s",time());
    $inDat['user_id'] = $user_id;
    $inDat['order_token'] = $order_token;
    $inDat['invo_num'] = $buy_num;
    $inDat['invo_num_raw'] = $buy_num;
    $inDay['buy_time'] =  date("Y-m-d H:i:s",time());
    $inDat['api_type'] = $APITYPE_PDD_SKU;
    $sql_id = $cnSql->insert_json("api_order_list",$inDat);
    if($sql_id > 0){
        $outJson->code = 0;
        $outJson->msg = '支付成功';
        $upDat['balance'] =  intval($userInfo['balance']) - intval($buy_price);
        $cnSql->update_json("users",$upDat,"id=$user_id");

        //记录账号金额明细
        $history['user_id'] = $user_id;
        $history['balance'] = intval($buy_price);
        $history['balance_list'] = $upDat['balance'];
        $history['source'] = "开通服务";
        $history['type'] = 1;
        $history['create_time'] = date("Y-m-d H:i:s",time());
        $history['remake'] = "开通解析接口";
        $history['order_id'] = $sql_id;
        $history['invo_num'] = $buy_num;
        $cnSql->insert_json("users_balance_histroy",$history);


    }else{
        $outJson->code = 500;
        $outJson->msg = "支付失败，请联系客服";
    }
    echo json_encode($outJson);

}



//开通CODE接口
if($uri == "/api/user/order/buy/pdd/token"){
    session_start();
    $user_id = $_SESSION['userInfo']['id'];
    $userInfo = $cnSql->read_only("users","id=$user_id");
    $buy_num = intval($_GET['num']);
    if($buy_num < 10){
        $outJson->msg = "购买点数至少10次！";
        $outJson->code = 402;
        echo json_encode($outJson);
        exit;
    }
    $buy_price = ($buy_num * (floatval($userInfo['api_amount_pddToken']))) * 100;
    if(intval($buy_price) > intval($userInfo['balance'])){
        $outJson->msg = "余额不足!";
        $outJson->code = 403;
        echo json_encode($outJson);
        exit;
    }

    $order_token = md5(time().rand(100,999));
    $inDat['order_time'] = date("Y-m-d H:i:s",time());
    $inDat['user_id'] = $user_id;
    $inDat['order_token'] = $order_token;
    $inDat['invo_num'] = $buy_num;
    $inDat['invo_num_raw'] = $buy_num;
    $inDay['buy_time'] =  date("Y-m-d H:i:s",time());
    $inDat['api_type'] = $APITYPE_PDD_TOKEN;
    $sql_id = $cnSql->insert_json("api_order_list",$inDat);
    if($sql_id > 0){
        $outJson->code = 0;
        $outJson->msg = '支付成功';
        $upDat['balance'] =  intval($userInfo['balance']) - intval($buy_price);
        $cnSql->update_json("users",$upDat,"id=$user_id");

        //记录账号金额明细
        $history['user_id'] = $user_id;
        $history['balance'] = intval($buy_price);
        $history['balance_list'] = $upDat['balance'];
        $history['source'] = "开通服务";
        $history['type'] = 1;
        $history['invo_num'] = $buy_num;
        $history['order_id'] = $sql_id;
        $history['create_time'] = date("Y-m-d H:i:s",time());
        $history['remake'] = "开通拼多多小号提取接口";
        $cnSql->insert_json("users_balance_histroy",$history);


    }else{
        $outJson->code = 500;
        $outJson->msg = "支付失败，请联系客服";
    }
    echo json_encode($outJson);

}

// #拼多多商品解析购买
// if($uri == "/api/user/order/buy/pdd/sku"){
//     $user_id = $_SESSION['userInfo']['id'];
//     $userInfo = $cnSql->read_only("users","id=$user_id");
//     $buy_num = intval($_GET['num']);
//     $buy_day = intval($_GET['day']);
//     if($buy_day != 1 && $buy_day != 30 && $buy_day != 90 && $buy_day != 365){
//         $outJson->msg = "购买套餐有误!";
//         $outJson->code = 401;
//         echo json_encode($outJson);
//         exit;
//     }
//     if($buy_num < 10 || $buy_num > 200){
//         $outJson->msg = "每秒请求次数有误!";
//         $outJson->code = 402;
//         echo json_encode($outJson);
//         exit;
//     }

//     switch($buy_day){
//         case 1:
//             $zk = 0.85;
//             break;
//         case 30:
//             $zk = 0.75;
//             break;
//         case 90:
//             $zk = 0.65;
//             break;   
//         case 365:
//             $zk = 0.5;
//             break;     
//     }
//     $buy_price = (($buy_num * $zk) * $buy_day) * 100;

//     if(intval($buy_price) > intval($userInfo['balance'])){
//         $outJson->msg = "余额不足!";
//         $outJson->code = 403;
//         echo json_encode($outJson);
//         exit;
//     }
    
//     $order_token = md5(time().rand(100,999));
//     if($buy_day == 1){
//         $order_time = date("Y-m-d H:i:s",strtotime('+1 day'));
//     }
//     if($buy_day == 30){
//         $order_time = date("Y-m-d H:i:s",strtotime('+1 month'));
//     }
//     if($buy_day == 90){
//         $order_time = date("Y-m-d H:i:s",strtotime('+3 month'));
//     }
//     if($buy_day == 365){
//         $order_time = date("Y-m-d H:i:s",strtotime('+1 year'));
//     }
//     $inDat['order_time'] = $order_time;
//     $inDat['user_id'] = $user_id;
//     $inDat['order_token'] = $order_token;
//     $inDat['speed'] = $buy_num;
//     $inDay['buy_time'] =  date("Y-m-d H:i:s",time());
//     $inDat['api_type'] = $APITYPE_PDD_SKU;
//     $inDat['buy_day'] = $buy_day;
//     $sql_id = $cnSql->insert_json("api_order_list",$inDat);
//     if($sql_id > 0){
//         $outJson->code = 0;
//         $outJson->msg = '支付成功';
//         $upDat['balance'] =  intval($userInfo['balance']) - intval($buy_price);
//         $cnSql->update_json("users",$upDat,"id=$user_id");

//         //记录账号金额明细
//         $history['user_id'] = $user_id;
//         $history['balance'] = intval($buy_price);
//         $history['type'] = 1;
//         $history['create_time'] = date("Y-m-d H:i:s",time());
//         $history['remake'] = "购买产品[".($userInfo['balance']/100)."元]";
//         $cnSql->insert_json("users_banlance_histroy",$history);


//     }else{
//         $outJson->code = 500;
//         $outJson->msg = "支付失败，请联系客服";
//     }
//     echo json_encode($outJson);

// }


#续费
if($uri == "/api/user/order/renew/pdd/sku"){
    session_start();
    $user_id = $_SESSION['userInfo']['id'];
    $order_id = $_GET['order_id'];
    $userInfo = $cnSql->read_only("users","id=$user_id");
    $orderInfo = $cnSql->read_only("api_order_list","id=$order_id and user_id=$user_id");  
    if($orderInfo == null){
        $outJson->code = 500;
        $outJson->msg = "订单无效";
        echo json_encode($outJson);
        exit;
    }
    $price = $userInfo['api_amount_pddsku'];
    $buy_num = intval($orderInfo['invo_num_raw']);
    $buy_price = (($buy_num * floatval($price))) * 100;
    if(intval($buy_price) > intval($userInfo['balance'])){
        $outJson->msg = "余额不足:".floatval($price);
        $outJson->code = 403;
        echo json_encode($outJson);
        exit;
    }
    
    $upDat['invo_num'] = intval($orderInfo['invo_num']) + $buy_num;
    $sql_id = $cnSql->update_json("api_order_list",$upDat,"id=$order_id");
    $outJson->code = 0;
    $outJson->msg = '续费成功';

 

    $upDat2['balance'] =  intval($userInfo['balance']) - intval($buy_price);
    $cnSql->update_json("users",$upDat2,"id=$user_id");

    //记录账号金额明细
    $history['user_id'] = $user_id;
    $history['balance'] = intval($buy_price);
    $history['balance_list'] = $upDat2['balance'];
    $history['type'] = 1;
    $history['create_time'] = date("Y-m-d H:i:s",time());
    $history['source'] = "续费";
    $history['remake'] = "续费服务";
    $history['invo_num'] = $buy_num;
    $history['order_id'] = $order_id;
    $cnSql->insert_json("users_balance_histroy",$history);
  
    echo json_encode($outJson);
}



#拼多多商品采集购买
if($uri == "/api/user/order/buy/pdd/search"){
    session_start();
    $user_id = $_SESSION['userInfo']['id'];
    $userInfo = $cnSql->read_only("users","id=$user_id");
    $buy_num = intval($_GET['num']);
    $buy_day = intval($_GET['day']);
    if($buy_day != 1 && $buy_day != 30 && $buy_day != 90 && $buy_day != 365){
        $outJson->msg = "购买套餐有误!";
        $outJson->code = 401;
        echo json_encode($outJson);
        exit;
    }
    if($buy_num < 10 || $buy_num > 200){
        $outJson->msg = "每秒请求次数有误!";
        $outJson->code = 402;
        echo json_encode($outJson);
        exit;
    }

    switch($buy_day){
        case 1:
            $zk = 0.85;
            break;
        case 30:
            $zk = 0.75;
            break;
        case 90:
            $zk = 0.65;
            break;   
        case 365:
            $zk = 0.5;
            break;     
    }
    $buy_price = (($buy_num * $zk) * $buy_day) * 100;

    if(intval($buy_price) > intval($userInfo['balance'])){
        $outJson->msg = "余额不足!";
        $outJson->code = 403;
        echo json_encode($outJson);
        exit;
    }
    
    $order_token = md5(time().rand(100,999));
    if($buy_day == 1){
        $order_time = date("Y-m-d H:i:s",strtotime('+1 day'));
    }
    if($buy_day == 30){
        $order_time = date("Y-m-d H:i:s",strtotime('+1 month'));
    }
    if($buy_day == 90){
        $order_time = date("Y-m-d H:i:s",strtotime('+3 month'));
    }
    if($buy_day == 365){
        $order_time = date("Y-m-d H:i:s",strtotime('+1 year'));
    }
    $inDat['order_time'] = $order_time;
    $inDat['user_id'] = $user_id;
    $inDat['order_token'] = $order_token;
    $inDat['speed'] = $buy_num;
    $inDay['buy_time'] =  date("Y-m-d H:i:s",time());
    $inDat['api_type'] = $APITYPE_PDD_SEARCH;
    $inDat['buy_day'] = $buy_day;
    $sql_id = $cnSql->insert_json("api_order_list",$inDat);
    if($sql_id > 0){
        $outJson->code = 0;
        $outJson->msg = '支付成功';
        $upDat['balance'] =  intval($userInfo['balance']) - intval($buy_price);
        $cnSql->update_json("users",$upDat,"id=$user_id");

        //记录账号金额明细
        $history['user_id'] = $user_id;
        $history['balance'] = intval($buy_price);
        $history['type'] = 1;
        $history['create_time'] = date("Y-m-d H:i:s",time());
        $history['remake'] = "购买产品[".($userInfo['balance']/100)."元]";
        $cnSql->insert_json("users_banlance_histroy",$history);


    }else{
        $outJson->code = 500;
        $outJson->msg = "支付失败，请联系客服";
    }
    echo json_encode($outJson);

}


//获取订单列表  
if($uri == "/api/user/goods/sku/order/list"){
    session_start();
    $api_type = $_GET['api_type'];
    $user_id = $_SESSION['userInfo']['id'];
    $page = $_GET['page'];
    $limit = $_GET['limit'];

    if($user_id){
        if($api_type == "pddsku"){
            $data = $cnSql->read("api_order_list",$page,$limit,"user_id=".$user_id." and api_type='pddsku' order by id desc",$count);
        }
        if($api_type == "pddToken"){
            $data = $cnSql->read("api_order_list",$page,$limit,"user_id=".$user_id." and api_type='pddToken' order by id desc",$count);
        }

        $outJson->data = $data;
        $outJson->count = $count;
        $outJson->code = 0;
        $outJson->msg = "SUCCESS";
    }else{
        $outJson->msg = "用户已过期，请重新登录";
        $outJson->code = 40001;
    }
    
    echo json_encode($outJson);

}

//余额变动（充值和使用）
if($uri == "/api/user/balance/histroy"){
    session_start();
    $user_id = $_SESSION['userInfo']['id'];
    $page = $_GET['page'];
    $limit = $_GET['limit'];

    if($user_id){
        $data = $cnSql->read("users_balance_histroy",$page,$limit,"user_id=".$user_id." order by id desc",$count);
        $outJson->data = $data;
        $outJson->count = $count;
        $outJson->code = 0;
        $outJson->msg = "SUCCESS";
    }else{
        $outJson->msg = "用户已过期，请重新登录";
        $outJson->code = 40001;
    }
    
    echo json_encode($outJson);
}

//接口使用明细
if($uri == "/api/user/order/histroy"){
    session_start();
    $user_id = $_SESSION['userInfo']['id'];
    $page = $_GET['page'];
    $limit = $_GET['limit'];

    if($user_id){

        $data = $cnSql->read("api_order_logs",$page,$limit,"user_id=".$user_id." order by id desc",$count);
        $outJson->data = $data;
        $outJson->count = $count;
        $outJson->code = 0;
        $outJson->msg = "SUCCESS";
    }else{
        $outJson->msg = "用户已过期，请重新登录";
        $outJson->code = 40001;
    }
    
    echo json_encode($outJson);
}