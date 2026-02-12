<?php

$arr = explode("?",$_SERVER['REQUEST_URI']);
$uri = $arr[0];


//编辑费用
if($uri == "/api/admin/card/edit/amount"){
    $id = $_GET['id'];
    $amount = $_GET['amount'];
    $up['card_amount'] = $amount;
    $cnSql->update_json("users_amount",$up,"id=$id");
    $outJson->code = 0;
    $outJson->msg = "更新成功";
    echo json_encode($outJson);
    exit;
}
//获取代理开卡费率
if($uri == "/api/admin/card/amount/list"){
    $page = $_REQUEST['page'];
    $limit = $_REQUEST['limit'];
    $data = $cnSql->read("users_amount",$page,$limit,"1=1 order by id desc",$number);
    $json->data = $data; 
    $json->code = 0;
    $json->count = $number;
    $cnJson->custom($json);
}

//官方人员登记
if($uri == "/api/admin/offcial/register"){
    $users = $_GET['user'];
    $in['users'] = $users;
    $in['reg_time'] = date("Y-m-d H:i:s");
    $in['views'] = 0;
    $cnSql->insert_json("pdd_offcial_register",$in);
    $outJson->code = 0;
    $outJson->msg = "登记成功";
    echo json_encode($outJson);
}

//官方人员账号登记
if($uri == "/api/admin/offcial/list"){
    $page = $_REQUEST['page'];
    $limit = $_REQUEST['limit'];
    $data = $cnSql->read("pdd_offcial_register",$page,$limit,"1=1 order by id desc",$number);
    $json->data = $data; 
    $json->code = 0;
    $json->count = $number;
    $cnJson->custom($json);
}

//获取代理列表
if($uri == "/api/admin/proxy/list"){
    $page = $_REQUEST['page'];
    $limit = $_REQUEST['limit'];
    $data = $cnSql->read("users",$page,$limit,"1=1 order by id desc",$number);
    for($i=0;$i<count($data);$i++){
        $data[$i]['orderCountToken'] = $cnSql->custom("SELECT sum(invo_num) as toast FROM api_order_list where api_type='pddToken' and user_id=".$data[$i]['id'],true)[0]['toast'];
        $data[$i]['orderCountAnaly'] = $cnSql->custom("SELECT sum(invo_num) as toast FROM api_order_list where api_type='pddsku' and user_id=".$data[$i]['id'],true)[0]['toast'];
    }
    $json->data = $data; 
    $json->code = 0;
    $json->count = $number;
    $cnJson->custom($json);
    exit;
}

//修改代理备注
if($uri == "/api/admin/proxy/remake/update"){
    $data = $_POST['data'];
    $remake = $_POST['remake'];
    $arr = explode(";",$data);
    $success = 0;
    for($i=0;$i<count($arr);$i++){
        $proxy_id = $arr[$i];
        if($proxy_id != ""){
            $success = $success + 1;
            $inDat['remake'] = $remake;
            $cnSql->update_json("users",$inDat,"id=$proxy_id");
        }
    }
    $outJson->msg = "设置备注成功";
    $outJson->code = 0;
    echo json_encode($outJson);
    exit;
}


//修改代理额度
if($uri == "/api/admin/proxy/card/update"){
    $data = $_POST['data'];
    $total = $_POST['total_card'];
    $arr = explode(";",$data);
    $success = 0;
    for($i=0;$i<count($arr);$i++){
        $proxy_id = $arr[$i];
        if($proxy_id != ""){
            $proxyInfo = $cnSql->read_only("users","id=$proxy_id");
            if($proxyInfo){
                $up['balance'] = intval($proxyInfo['balance']) + ($total * 100);
                $cnSql->update_json("users",$up,"id=$proxy_id");
                $success = $success + 1;

                //记录账号金额明细
                $history['user_id'] = $user_id;
                $history['balance'] = intval($buy_price*100);
                $history['balance_list'] = $up['balance'];
                $history['source'] = "充值";
                $history['type'] = 0;
                $history['invo_num'] = $buy_num;
                $history['create_time'] = date("Y-m-d H:i:s",time());
                $history['remake'] = "管理员充值额度";
                $cnSql->insert_json("users_balance_histroy",$history);
          
            }
            

        }
    }
    $outJson->msg = "成功更新".$success."名代理额度";
    $outJson->code = 0;
    echo json_encode($outJson);

    
    exit;
}

//更新费率
if($uri == "/api/admin/user/api/amount/pddToken"){
    $userId = $_GET['id'];
    $value = $_GET['value'];
    $upDat['api_amount_pddToken'] = $value;
    $cnSql->update_json("users",$upDat,"id=$userId");
    $outJson->code = 0;
    $outJson->msg = "操作成功";
    echo json_encode($outJson);
}
if($uri == "/api/admin/user/api/amount/pddSku"){
    $userId = $_GET['id'];
    $value = $_GET['value'];
    $upDat['api_amount_pddsku'] = $value;
    $cnSql->update_json("users",$upDat,"id=$userId");
    $outJson->code = 0;
    $outJson->msg = "操作成功";
    echo json_encode($outJson);
}

//创建新代理
if($uri == "/api/admin/proxy/create"){
    $user = $_REQUEST['user'];
    $pass = $_REQUEST['pass'];
    $remake = $_REQUEST['remake'];
    $api_amount_pddsku = $_REQUEST['api_amount_pddsku'];
    $api_amount_pddToken= $_REQUEST['api_amount_pddToken'];
    $balance = intval($_REQUEST['amount']);
    if($user == "" || $pass == ""){
        $outJson->code = 501;
        $outJson->msg = "账号或密码不能为空";
        echo json_encode($outJson);
        exit;
    }
    $data = $cnSql->read_only("users","user='$user'");
    if($data != null){
        $outJson->msg = "账号已经存在";
        $outJson->code = 400;
        echo json_encode($outJson);
        exit;
    }
    $inDat['user'] = $user;
    $inDat['pass'] = $pass;
    $inDat['remake'] = $remake;
    $inDat['api_amount_pddToken'] = $api_amount_pddToken;
    $inDat['api_amount_pddsku'] = $api_amount_pddsku;
    $inDat['balance'] = floatval($balance) * 100;

    $sql_id = $cnSql->insert_json("users",$inDat);
    if($sql_id){
        $outJson->msg = "创建成功";
        $outJson->code = 0;
    }else{
        $outJson->msg = "创建失败，请检查";
        $outJson->code = 100;
    }
    echo json_encode($outJson);
    exit;
}

//获取地址列表
if($uri == "/api/admin/addr/list"){
    $page = $_GET['page'];
    $limit = $_GET['limit'];
    $review = $_GET['review'];
    //$data = $cnSql->custom("select pdd_order_list.*,auth_list_user.user FORM pdd_addr_list JOIN auth_list_user ON auth_list_user.id=pdd_addr_list.user_id where review=$review order by id desc",true);
    $data = $cnSql->read("pdd_addr_list",$page,$limit,"review=$review order by id desc",$number);
    $json->data = $data;
    $json->code = 0;
    $json->count = $number;
    $cnJson->custom($json);
    exit;
}
?>