<?php

//新用户注册
if($uri == "/api/user/reg"){
    $mobile = replace_ags($_GET['mobile']);
    $pass = replace_ags($_GET['pass']);
    if(strlen($mobile) != 11){
        $outJson->msg = "手机号不正确";
        $outJson->code = 501;
        echo json_encode($outJson);
        exit;
    }
    if(strlen($pass)<5 || strlen($pass)>16){
        $outJson->msg = "登录密码长度不正确";
        $outJson->code = 502;
        echo json_encode($outJson);
        exit;
    }
    if($cnSql->read_only("users","user='$mobile'")){
        $outJson->msg = "手机号已被注册";
        $outJson->code = 503;
        echo json_encode($outJson);
        exit;
    }
    $inDat['user'] = $mobile;
    $inDat['pass'] = $pass;
    $inDat['create_time'] = date("Y-m-d H:i:s",time());
    $inDat['reg_ip'] = $cnNl->getIp();
    $cnSql->insert_json("users",$inDat);
    $outJson->code = 0;
    $outJson->msg = "注册成功";
    echo json_encode($outJson);
}

//用户登录
if($uri == "/api/user/login"){
    session_start();
    $mobile = replace_ags($_GET['mobile']);
    $pass = replace_ags($_GET['pass']);

    if(strlen($pass)<5 || strlen($pass)>16){
        $outJson->msg = "登录密码长度不正确";
        $outJson->code = 502;
        echo json_encode($outJson);
        exit;
    }
    $data = $cnSql->read_only("users","user='$mobile'");
    if($data == null){
        $outJson->msg = "用户名不存在";
        $outJson->code = 404;
        echo json_encode($outJson);
        exit;
    }
    if(md5($data['pass']) != md5($pass)){
        $outJson->msg = "登录密码错误";
        $outJson->code = 408;
        echo json_encode($outJson);
    }else{
        $_SESSION['userInfo'] = $data;
        $_SESSION['user'] = true;
        $outJson->code = 0;
        $outJson->msg = "SUCCESS";
        $inDat['login_ip'] = $cnNl->getIp();
        $inDat['login_time'] = date("Y-m-d H:i:s",time());
        $inDat['user_id'] = $data['id'];
        $cnSql->insert_json("users_login_log",$inDat);
        echo json_encode($outJson);
    }
}

//获取个人信息
if($uri == "/api/user/info"){
    session_start();
    $user_id = $_SESSION['userInfo']['id'];
    if($user_id == null){
        $outJson->code = 404;
        $outJson->msg = "NOT LOGIN";
        echo json_encode($outJson);
        exit;
    }
    $data = $cnSql->read_only("users","id=$user_id");
    $outJson->data = $data;
    $outJson->code = 0;
    $outJson->msg = "SUCCESS";
    echo json_encode($outJson);
}

//充值卡充值
if($uri == "/api/user/recharge"){
    session_start();
    $cdkey = $_GET['cdkey'];
    $user_id = $_SESSION['userInfo']['id'];
    $data = $cnSql->read_only("cdkey_list","is_use=0 and cdkey='$cdkey'");
    $userInfo = $cnSql->read_only("users","id=$user_id");
    if($userInfo == null){
        $outJson->code = 500;
        $outJson->msg = "已掉线，请重新登录";
        echo json_encode($outJson);
        exit;
    }
    if($data==null){
        $outJson->code = 400;
        $outJson->msg = "充值卡不存在或已被使用";
        echo json_encode($outJson);
        exit;
    }
    //更新充值额度
    $upDat['balance'] = $userInfo['balance'] + intval($data['balance']);
    $cnSql->update_json("users",$upDat,"id=$user_id");

    //记录账号金额明细
    $history['user_id'] = $user_id;
    $history['balance'] = intval($data['balance']);
    $history['type'] = 0;
    $history['create_time'] = date("Y-m-d H:i:s",time());
    $history['remake'] = "使用充值卡[".($userInfo['balance']/100)."元]";
    $cnSql->insert_json("users_balance_histroy",$history);


    //更新充值卡
    $upDat2['is_use'] = 1;
    $upDat2['use_time'] = date("Y-m-d H:i:s",time());
    $upDat2['user_id'] = $user_id;
    $cdid = $data['id'];
    $cnSql->update_json("cdkey_list",$upDat2,"id=$cdid");
    $outJson->code = 0;
    $outJson->msg = "充值成功";
    echo json_encode($outJson);

}

//获取登录日志
if($uri == "/api/user/login/histroy"){
    session_start();
    $user_id = $_SESSION['userInfo']['id'];
    $page = $_GET['page'];
    $limit = $_GET['limit'];
    $data = $cnSql->read("users_login_log",$page,$limit,"user_id=$user_id",$total);
    $outJson->data = $data;
    $outJson->code = 0;
    echo json_encode($outJson);
}



?>