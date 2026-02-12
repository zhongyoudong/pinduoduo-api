<?php

$arr = explode("?",$_SERVER['REQUEST_URI']);
$uri = $arr[0];

//管理员登录
if($uri == "/api/admin/login"){
    session_start();
    $user = replace_ags($_REQUEST['user']);
    $pass = replace_ags($_REQUEST['pass']);
    $returnDat = $cnSql->read_only("admins","user='$user' and pass='$pass'");
    if($returnDat != null){
        $_SESSION['admin'] = true;
        $_SESSION['id'] = $returnDat['id'];
        $_SESSION['level'] = $returnDat['level'];
        $_SESSION['user'] = $returnDat['user'];
        $_SESSION['power'] = $returnDat['power'];
        $_SESSION['publicKey'] = $returnDat['publicKey'];
        $json->code = 200;
        $json->data = "登录成功";
        $json->data = $data;
    }
    else{
        $json->code = 301;
        $json->data = "登录失败，请检查账号或密码!";
    }
    $cnJson->custom($json);
    exit;
}

//获取接口列表
if($uri == "/api/interface/list"){
    $page = $_GET['page'];
    $limit = $_GET['limit'];
    $api_type = $_GET['api_type'];
    $data = $cnSql->read("api_interface_list",$page,$limit,"api_type='$api_type'",$total);
    if($data == null){
        $outJson->code = 500;
        $outJson->msg = "暂未配置接口信息";
    }else{
        $outJson->total = $total;
        $outJson->code = 0;
        $outJson->data = $data;
    }
    echo json_encode($outJson);
}

//重新重置接口到redis
if($uri == "/api/interface/redis"){
    $api_type = $_GET['api_type'];
    if($api_type == ""){
        $outJson->code = 500;
        $outJson->msg = "接口类型不能为空";
        echo json_encode($outJson);
        exit;
    }
    $interface = $cnSql->read_all("api_interface_list","api_type='$api_type' and api_off=1 and api_state=0");
    $redis->set("sku:server:api:$api_type",json_encode($interface));
    $outJson->msg = "刷新".count($interface)."条接口成功";
    $outJson->code = 0;
    echo json_encode($outJson,JSON_UNESCAPED_UNICODE);

}

//添加sku接口服务
if($uri == "/api/interface/add"){
    $api_url = $_POST['api_url'];
    $api_type = $_POST['api_type'];
    if($api_type == ""){
        $outJson->code = 500;
        $outJson->msg = "接口类型不能为空";
        echo json_encode($outJson);
        exit;
    }
    if($api_url == ""){
        $outJson->code = 500;
        $outJson->msg = "接口地址不能为空";
        echo json_encode($outJson);
        exit;
    }
    $inDat['api_type'] = $api_type;
    $inDat['api_url'] = $api_url;
    $sql_id = $cnSql->insert_json("api_interface_list",$inDat);
    if($sql_id){
        $outJson->code = 0;
        $outJson->msg = "接口添加成功";
        
    }else{
        $outJson->code = 400;
        $outJson->msg = "接口添加失败";
    }

    echo json_encode($outJson,JSON_UNESCAPED_UNICODE);

}


if($uri == "/api/admin/api/sku/remake"){
    $skuId = $_GET['id'];
    $remake = $_GET['remake'];
    $upDat['remake'] = $remake;
    $cnSql->update_json("api_order_list",$upDat,"id=$skuId");
    $outJson->code = 0;
    $outJson->msg = "操作成功";
    echo json_encode($outJson);
}

?>