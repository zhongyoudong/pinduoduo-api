<?php


#获取近7天数据报表
if($uri == "/api/admin/7dat/statis"){
    $index = 0;
    for($i=6;$i>=0;$i--){
        $s_time = date("Y-m-d",strtotime("-$i day"));
        $time_list[$index] = date("m月d号",strtotime("-$i day"));
        $total_token_unline[$index] = $cnSql->total_custom("SELECT id FROM pdd_token_all where import_time > '$s_time 00:00:00' and import_time < '$s_time 23:59:59' and pdd_unline=1",true);
        $total_token_online[$index] = $cnSql->total_custom("SELECT id FROM pdd_token_all where import_time > '$s_time 00:00:00' and import_time < '$s_time 23:59:59' and pdd_unline=0",true);
        $total_token_new_add[$index] = $cnSql->total_custom("SELECT id FROM pdd_token_all where import_time > '$s_time 00:00:00' and import_time < '$s_time 23:59:59'",true);
        $index = $index + 1;
        
    }
    $outJson->statis_time = $time_list;
    $outJson->statis_time = $time_list;
    $outJson->total_token_unline = $total_token_unline;
    $outJson->total_token_online = $total_token_online;
    $outJson->total_token_new_add = $total_token_new_add;
    $outJson->code = 0;

    echo json_encode($outJson);
}

/**
 * @name 获取实时账号扫描状态
 */
if($uri == "/api/admin/token/scan_status"){
    // 统计最近5分钟内更新的账号数量（活跃扫描）
    $scan_active_5min = $cnSql->total_custom("SELECT id FROM pdd_token_all WHERE update_time > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    
    // 获取最近10条更新记录
    $recent_updates = $cnSql->custom("SELECT id, pdd_uid, pdd_unline, update_time FROM pdd_token_all ORDER BY update_time DESC LIMIT 10", true);
    
    $data->active_count = $scan_active_5min;
    $data->recent_list = $recent_updates;
    
    $outJson->code = 200;
    $outJson->data = $data;
    echo json_encode($outJson);
}

/**
 * @name 统计账号情况面板
 */
if($uri == "/api/admin/token/statis"){
    $today = date("Y-m-d",time())." 23:59:59";
    $pdd_online = $cnSql->total("pdd_token_all","pdd_unline=0");
    $pdd_unline = $cnSql->total("pdd_token_all","pdd_unline=1");
    $pdd_notdead = $cnSql->total("pdd_token_all","pdd_unline=0 and is_dead=1");
    $pdd_sendr_text = $cnSql->total("pdd_token_all","pdd_unline=0 and sendr_text=1");
    $pdd_sendr_pic = $cnSql->total("pdd_token_all","pdd_unline=0 and sendr_pic=1");
    $pdd_invoke= $cnSql->total("pdd_token_all","invoke=1 and pdd_unline=0");
    $pdd_newtoken = $cnSql->total("pdd_token_all","update_time > DATE_SUB(curdate(),interval 3 day)");
    $pdd_discount = $cnSql->custom("select sum(discount) from pdd_token_all");
    $pdd_discount = $pdd_discount[0]['sum(discount)'] / 100;

    $data->pdd_online = $pdd_online;
    $data->pdd_unline = $pdd_unline;
    $data->pdd_newtoken = $pdd_newtoken;
    $data->pdd_discount = $pdd_discount;
    $data->pdd_invoke = $pdd_invoke;
    $data->pdd_notdead = $pdd_notdead;
    $data->pdd_sendr_text = $pdd_sendr_text;
    $data->pdd_sendr_pic = $pdd_sendr_pic;
    $inDat['statis_data'] = json_encode($data);
    $inDat['date'] = $today;
    $sql_id = $cnSql->insert_json("pdd_token_statis",$inDat);
    if(!$sql_id){
        $cnSql->update_json("pdd_token_statis",$inDat,"date='$today'");
    }
    $outJson->code = 200;
    $outJson->data = $data;
    echo json_encode($outJson);
}

/**
 * @ 统计记录
 */
if($uri == "/api/admin/export/history"){
    $page = $_GET['page'];
    $limit = $_GET['limit'];
    $data = $cnSql->read("pdd_token_export_history",$page,$limit,"1=1 order by id desc",$total);
    $outJson->data = $data;
    $outJson->count = $total;
    $outJson->code = 0;
    $outJson->listId = intval($data[0]['end_id'])+1;
    echo json_encode($outJson);
}
/**
 * @ 统计记录-2
 */
if($uri == "/api/admin/export/history2"){
    $page = $_GET['page'];
    $limit = $_GET['limit'];
    $data = $cnSql->read("pdd_token_export_history2",$page,$limit,"1=1 order by id desc",$total);
    $outJson->data = $data;
    $outJson->count = $total;
    $outJson->code = 0;
    $outJson->listId = intval($data[0]['end_id'])+1;
    echo json_encode($outJson);
}

/**
 * @ 导出小号
 */
if($uri == "/api/token/export"){
    $startId = $_GET['startId'];
    $number = $_GET['number'];
    $pdd_ua_type = $_GET['pdd_ua_type'];
    //是否避开优惠券
    $isAvoidCoupon = $_GET['isAvoidCoupon'];

    $where = "";
    
    $filename = $startId."_".$number."个";
    header("Content-type:application/octet-stream");
    header("Accept-Ranges:bytes"); 
    header("Content-Disposition:attachment;filename=$filename.txt"); 
    header("Expires:0"); 
    header("Cache-Control:must-revalidate,post-check=0,pre-check=0 "); 
    header("Pragma:public");

    if($isAvoidCoupon == 1){
        $where .= " and discount<=0";
    }
    
    if($pdd_ua_type == "QQ"){
        $where .= " and pdd_ua_type='QQ'";
    }
    if($pdd_ua_type == "WX"){
        $where .= " and pdd_ua_type='WX'";
    }
    if($pdd_ua_type == "APP"){
        $where .= " and pdd_ua_type='APP'";
    }
    $data = $cnSql->read_all("pdd_token_all","id>$startId and pdd_unline=0 $where limit 0,$number");
    for($i=0;$i<count($data);$i++){
        $listId = $data[$i]['id'];
        echo $data[$i]['pdd_uid']."----".$data[$i]['pdd_token']."----".$data[$i]['pdd_ua']."\r\n";
    }
    $inDat['export_time'] = date("Y-m-d H:i:s",time());
    $inDat['num'] = $number;
    $inDat['start_id'] = $startId;
    $inDat['end_id'] = $listId;
    $index = count($data) -1 ;
    $inDat['token_import_time_end'] = $data[$index]['import_time'];
    $inDat['token_import_time_start'] = $data[0]['import_time'];
    $cnSql->insert_json("pdd_token_export_history",$inDat);
}




/**
 * @ 统计账号可导出数量
 */
if($uri == "/api/token/export/statis"){

    //可以导出的数量
    $now_time_add1day = date("Y-m-d H:i:s",time() - 86400);
    $ret = $cnSql->custom("select count(id) as num from pdd_token_all where pdd_unline=0 and invoke=0 and expiration_time <= '$now_time_add1day'",true);
    $export_num = $ret[0]['num'];

     //当前使用中的数量
     $now_time= date("Y-m-d H:i:s",time());
     $ret = $cnSql->custom("select count(id) as num from pdd_token_all where pdd_unline=0 and expiration_time > '$now_time'",true);
     $use_num = $ret[0]['num'];

     //存在平台券的数量(且未占用)
     $now_time= date("Y-m-d H:i:s",time());
     $ret = $cnSql->custom("select count(id) as num from pdd_token_all where pdd_unline=0 and discount>0 and expiration_time <= '$now_time'",true);
     $discount_num = $ret[0]['num'];

    //存在平台券的数量(占用中)
     $now_time= date("Y-m-d H:i:s",time());
     $ret = $cnSql->custom("select count(id) as num from pdd_token_all where pdd_unline=0 and discount>0 and expiration_time > '$now_time'",true);
     $discount_num_not = $ret[0]['num'];
      

    $outJson->export_num = $export_num;
    $outJson->discount_num_not = $discount_num_not;
    
    $outJson->use_num = $use_num;
    $outJson->discount_num = $discount_num;
    $outJson->code = 0;
    echo json_encode($outJson);

}

/**
 * @ 导出平台券（可使用）
 */
if($uri == "/api/token/export/discount/use"){
    $now_time_add1day = date("Y-m-d H:i:s",time());
    $data = $cnSql->read_all("pdd_token_all","pdd_unline=0 and discount>0 and expiration_time <= '$now_time_add1day'");
    for($i=0;$i<count($data);$i++){
        $str = $data[$i]['pdd_uid']."----".$data[$i]['pdd_token']."----".$data[$i]['pdd_ua']."\r\n";
        $export_data .= $str;
    }
    $filename = "平台券可使用.txt";
    header("Content-type:application/octet-stream");
    header("Accept-Ranges:bytes");
    header("Content-Disposition:attachment;filename=$filename");
    header("Expires:0");
    echo $export_data;

}


/**
 * @ 导出小号-高级加密 (不导出到期未超时24小时，留给用户续期，避免重复导出)
 */
if($uri == "/api/token/export/encryption"){
   
    //是否避开优惠券
    $isAvoidCoupon = $_GET['isAvoidCoupon'];
    //避开非系统号
    $isAvoidNoSystem = $_GET['isAvoidNoSystem'];
    //仅导出可发消息
    $isSendText = $_GET['isSendText'];
    //仅导出可发图片
    $isSendPic = $_GET['isSendPic'];
    //是否加密
    $isEncode = $_GET['isEncode'];

    //导出数量
    $number = $_GET['number'];
    //有效天数
    $day = intval($_GET['day']);
    if($day<=0){
        $outJson->code = 501;
        $outJson->msg = "有效时间不可为空";
        echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
        exit;
    }
    //当前时间 - 24小时
    $now_time_add1day = date("Y-m-d H:i:s",time() - 86400*3);

    //基础查询条件（保持在线状态，时间没有到期或到期没超过24小时）
    $where = "invoke=0 and pdd_unline=0 and expiration_time <= '$now_time_add1day'";
    //是否避开优惠券
    if($isAvoidCoupon == 1){
        $where .= " and discount<=0";
    }
    if($isSendPic == 1){
        $where .= " and sendr_pic=1";
    }
    if($isSendText == 1){
        $where .= " and sendr_text=1";
    }
    
    //是否避开非系统号
    if($isAvoidNoSystem == 1){
        //$where .= " and pdd_system=1";
    }

    $data = $cnSql->read_all("pdd_token_all",$where . " limit 0,$number");
    $startId = $data[0]['id'];
    for($i=0;$i<count($data);$i++){
        $listId = $data[$i]['id'];
        $sig = md5($data[$i]['id']."pdd".$data[$i]['pdd_uid'].rand(10000,99999).time());
        
        if($isEncode == "1"){
            $uuid = dechex($data[$i]['id'])."-".$data[$i]['pdd_uid']."-".$sig;
            $up['uuid'] = $uuid;
        }else{
            $uuid = $data[$i]['pdd_uid']."----".$data[$i]['pdd_token']."----".$data[$i]['pdd_ua'];
            $up['uuid'] = "";
        }
        
        $export_data = $export_data . $uuid."\r\n";   
        //echo json_encode($data[$i])."\r\n"; 
        $id = $data[$i]['id'];
        //设置锁定时间
        $up['lock_time'] = date("Y-m-d H:i:s",time());
        //设置过期时间
        $up['expiration_time'] = date("Y-m-d H:i:s",time() + (86400 * $day));
        
        $up['export_num'] = intval($data[$i]['export_num']) + 1;
        $cnSql->update_json("pdd_token_all",$up,"id=$id");
        $listId = $data[$i]['id'];
    }


    $inDat['export_time'] = date("Y-m-d H:i:s",time());
    $inDat['num'] = $number;
    $inDat['start_id'] = $startId;
    $inDat['end_id'] = $listId;
    $index = count($data) -1 ;
    $inDat['token_import_time_end'] = $data[$index]['import_time'];
    $inDat['token_import_time_start'] = $data[0]['import_time'];
    $cnSql->insert_json("pdd_token_export_history2",$inDat);
    $filename = $startId."_".count($data)."个多多采购号";
    header("Content-type:application/octet-stream");
    header("Accept-Ranges:bytes"); 
    header("Content-Disposition:attachment;filename=$filename.txt"); 
    header("Expires:0"); 
    header("Cache-Control:must-revalidate,post-check=0,pre-check=0 "); 
    header("Pragma:public");
    echo $export_data;
    echo "导出时间：".date("Y-m-d H:i:s",time())."\t到期时间:".date("Y-m-d H:i:s",time() + (86400 * $day))."\r\n";
}

//根据ID获取账号（内部）
if($uri == "/api/token/info"){
    $id = $_GET['id'];
    $data = $cnSql->read_only("pdd_token_all","id=$id");
    echo json_encode($data);
}


//下载在线小号
if($uri == "/api/token/download/online"){
    $filename = "TOKEN";
    header("Content-type:application/octet-stream");
    header("Accept-Ranges:bytes"); 
    header("Content-Disposition:attachment;filename=$filename.txt"); 
    header("Expires:0"); 
    header("Cache-Control:must-revalidate,post-check=0,pre-check=0 "); 
    header("Pragma:public");
    $data = $cnSql->read_all("pdd_token_all","pdd_unline=0");
    for($i=0;$i<count($data);$i++){
        echo $data[$i]['pdd_uid']."----".$data[$i]['pdd_token']."----".$data[$i]['pdd_ua']."\r\n";

    }
}

/**
 * @name 下载包含优惠券的号
 */
if($uri == "/api/token/download/discount"){
    $filename = "TOKEN_discount";
    header("Content-type:application/octet-stream");
    header("Accept-Ranges:bytes"); 
    header("Content-Disposition:attachment;filename=$filename.txt"); 
    header("Expires:0"); 
    header("Cache-Control:must-revalidate,post-check=0,pre-check=0 "); 
    header("Pragma:public");
    $data = $cnSql->read_all("pdd_token_all","pdd_unline=0 and discount>0");
    for($i=0;$i<count($data);$i++){
        echo $data[$i]['pdd_uid']."----".$data[$i]['pdd_token']."----".$data[$i]['pdd_ua']."----".$data[$i]['discount']."\r\n";

    }
}


/**
 * @name 下载近期转换成功的号
 */
if($uri == "/api/token/download/refresh"){
    $filename = "TOKEN_refresh";
    header("Content-type:application/octet-stream");
    header("Accept-Ranges:bytes"); 
    header("Content-Disposition:attachment;filename=$filename.txt"); 
    header("Expires:0"); 
    header("Cache-Control:must-revalidate,post-check=0,pre-check=0 "); 
    header("Pragma:public");
    $data = $cnSql->read_all("pdd_token_all","update_time > DATE_SUB(curdate(),interval 3 day)");
    for($i=0;$i<count($data);$i++){
        echo $data[$i]['pdd_uid']."----".$data[$i]['pdd_token']."----".$data[$i]['pdd_ua']."----".$data[$i]['discount']."\r\n";

    }
}

/**
 * @name 下载全部离线账号
 */
if($uri == "/api/token/download/unline"){
    $filename = "TOKEN_unline";
    header("Content-type:application/octet-stream");
    header("Accept-Ranges:bytes"); 
    header("Content-Disposition:attachment;filename=$filename.txt"); 
    header("Expires:0"); 
    header("Cache-Control:must-revalidate,post-check=0,pre-check=0 "); 
    header("Pragma:public");
    $data = $cnSql->read_all("pdd_token_all","pdd_unline=1");
    for($i=0;$i<count($data);$i++){
        echo $data[$i]['pdd_uid']."----".$data[$i]['pdd_token']."----".$data[$i]['pdd_ua']."----".$data[$i]['discount']."\r\n";

    }
}


/**
 * @name 根据ID获取Token详情（用于复制）
 */
if($uri == "/api/admin/token/detail"){
    $id = $_GET['id'];
    $data = $cnSql->read_only("pdd_token_all","id=$id");
    
    // 仅返回需要的字段
    $outData['pdd_token'] = $data['pdd_token'];
    $outData['pdd_uid'] = $data['pdd_uid'];
    $outData['pdd_ua'] = $data['pdd_ua'];
    
    $outJson->code = 0;
    $outJson->data = $outData;
    echo json_encode($outJson);
}

/**
 * @name 获取小号列表（仅获取未掉线，支持排序）
 */
if($uri == "/api/token/online/list"){
    $page = $_GET['page'];
    $limit = $_GET['limit'];
    
    // 获取排序参数
    $sort_field = isset($_GET['sort_field']) ? $_GET['sort_field'] : 'id';
    $sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'desc';
    
    // 白名单验证排序字段，防止SQL注入
    $allowed_sort_fields = ['id', 'import_time', 'discount', 'update_time', 'expiration_time'];
    if(!in_array($sort_field, $allowed_sort_fields)){
        $sort_field = 'id';
    }
    
    // 验证排序顺序
    $sort_order = strtolower($sort_order) === 'asc' ? 'asc' : 'desc';

    // 搜索条件
    $where = "pdd_unline=0";
    $search_type = isset($_GET['search_type']) ? $_GET['search_type'] : '';
    $search_value = isset($_GET['search_value']) ? $_GET['search_value'] : '';

    if ($search_value !== '') {
        if ($search_type === 'id') {
            $where .= " and id = " . intval($search_value);
        } elseif ($search_type === 'pdd_uid') {
            $where .= " and pdd_uid = '$search_value'";
        }
    }
    
    // 仅查询非敏感字段
    $fields = "id, pdd_uid, update_time, expiration_time, discount, import_time, pdd_ua_type";
    
    $data = $cnSql->custom("select $fields from pdd_token_all where $where order by $sort_field $sort_order limit ".(($page-1)*$limit).",$limit");
    $total = $cnSql->total("pdd_token_all", $where);
    
    $outJson->data = $data;
    $outJson->count = $total;
    $outJson->code = 0;
    echo json_encode($outJson);
}

/**
 * 上传优惠券和拼多多uid
 */
if($uri == "/api/token/upload/discount"){
    $postJson = json_decode(file_get_contents("php://input"),true);
    $pdd_uid = $postJson['pdd_uid'];
    $coupon_code = $postJson['coupon_code'];
    $cost = $postJson['cost'];
    $create_time = $postJson['create_time'];
    if(!$pdd_uid){
        $outJson->code = 501;
        $outJson->msg = "拼多多uid不可为空";
        echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
        exit;
    }
    if(!$coupon_code){
        $outJson->code = 502;
        $outJson->msg = "拼多多券ID不可为空";
        echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $inData = array(
        "pdd_uid" => $pdd_uid,
        "coupon_code" => $coupon_code,
        "cost" => $cost,
        "status" => 0
    );
    $addedId = $cnSql->insert_json("pdd_coupon_list",$inData);
    if($addedId){
        $outJson->code = 0;
        $outJson->msg = "添加成功";
    }else{
        $outJson->code = 400;
        $outJson->msg = "添加失败";
    }

    echo json_encode($outJson);
    
}


/**
 * 上传优惠券和拼多多uid （同1个号多张券，即使券是空的也会触发）
 */
if($uri == "/api/token/upload/discount2"){
    $postJson = json_decode(file_get_contents("php://input"),true);
    $pdd_uid = $postJson['pdd_uid'];
    $coupons = isset($postJson['coupon']) ? $postJson['coupon'] : []; // User provided "coupon" key in JSON example
    
    if(!$pdd_uid){
        $outJson->code = 501;
        $outJson->msg = "拼多多uid不可为空";
        echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
        exit;
    }
   
    // 1. 处理上传的优惠券
    // 优化：先一次性查询出该用户所有的优惠券，减少循环查询数据库
    $existing = $cnSql->read_all("pdd_coupon_list", "pdd_uid='$pdd_uid'");
    $existing_map = [];
    if (is_array($existing)) {
        foreach ($existing as $row) {
            $existing_map[$row['coupon_code']] = $row;
        }
    }

    $incoming_codes = [];
    foreach ($coupons as $coupon) {
        $coupon_code = $coupon['coupon_code'];
        $cost = $coupon['cost'];
        
        if (!$coupon_code) continue;
        
        $incoming_codes[] = $coupon_code;
        
        // 检查该券是否存在
        if (isset($existing_map[$coupon_code])) {
            $exist = $existing_map[$coupon_code];
            // 如果存在，更新状态为0（未使用），防止之前被误标记
            // 只有当状态不为0时才更新，减少数据库操作
            if ($exist['status'] != 0 || $exist['cost'] != $cost) {
                $updateData = array(
                    "status" => 0,
                    "cost" => $cost,
                    "update_time" => date("Y-m-d H:i:s")
                );
                $cnSql->update_json("pdd_coupon_list", $updateData, "id=" . $exist['id']);
            }
            // 从map中移除，剩下的就是需要废弃的
            unset($existing_map[$coupon_code]);
        } else {
            // 如果不存在，插入新记录
            $inData = array(
                "pdd_uid" => $pdd_uid,
                "coupon_code" => $coupon_code,
                "cost" => $cost,
                "status" => 0,
                "create_time" => date("Y-m-d H:i:s")
            );
            $cnSql->insert_json("pdd_coupon_list", $inData);
        }
    }
    
    // 2. 处理已失效的优惠券
    // 剩下的existing_map就是数据库中有但本次上传没有的券，标记为已使用
    foreach ($existing_map as $item) {
        if ($item['status'] != 2) {
             $cnSql->update_json("pdd_coupon_list", array("status" => 2, "update_time" => date("Y-m-d H:i:s")), "id=" . $item['id']);
        }
    }
    
    // 更新账号的 coupon_time
    $cnSql->update_json("pdd_token_all", array("coupon_time" => date("Y-m-d H:i:s")), "pdd_uid='$pdd_uid'");

    $outJson->code = 0;
    $outJson->msg = "同步成功";
    $outJson->processed_count = count($incoming_codes);
    $outJson->expired_count = count($existing_map);

    echo json_encode($outJson);
}

/**
 * 按照指定优惠券面额获取1个Pdd_uid
 */
if($uri == "/api/token/get/pdd/discount"){
    $cost = $_GET['cost'];
    // 根据cost查找pdd_coupon_list表中的记录
    $data = $cnSql->custom("SELECT * FROM pdd_coupon_list WHERE cost = $cost AND status = 0 LIMIT 1");
    
    // 如果找到了对应cost的优惠券记录
    if(count($data) > 0) {
        // 获取pdd_uid
        $pdd_uid = $data[0]['pdd_uid'];
        
        // 使用pdd_uid查找pdd_token_all表中对应的记录
        $token_data = $cnSql->custom("SELECT * FROM pdd_token_all WHERE pdd_uid = '$pdd_uid'");
        
        // 如果找到了对应的token记录
        if(count($token_data) > 0) {
            $outJson->token_info = $token_data[0];
        }
    } else {
        $data = array(); // 确保data变量存在，即使没有找到记录
    }
    if(count($data) > 0){
        $outJson->code = 0;
        $outJson->coupon_info = $data[0];
        $outJson->token_info = $token_data[0];
    }else{
        $outJson->code = 400;
        $outJson->msg = "没有找到指定优惠券面额的Pdd_uid";
    }
    echo json_encode($outJson);
}

/**
 * 反馈券使用状态
 */
if($uri == "/api/token/get/pdd/discount/update"){
    $id = $_GET['id'];
    if($id){
        $cnSql->update_json("pdd_coupon_list",array("status"=>2,"update_time"=>date("Y-m-d H:i:s")),"id=$id");
        $outJson->code = 0;
        $outJson->msg = "更新成功";
    }else{
        $outJson->code = 400;
        $outJson->msg = "更新失败";
    }
    echo json_encode($outJson);
}

/**
 * @name 分析优惠券统计（手动/定时触发）
 * @param date 选填，默认为当天
 */
if($uri == "/api/admin/coupon/analyze"){
    $date = isset($_GET['date']) ? $_GET['date'] : date("Y-m-d");
    $start_time = $date . " 00:00:00";
    $end_time = $date . " 23:59:59";
    
    // 统计新增
    $added_sql = "SELECT COUNT(*) as count, SUM(cost) as amount FROM pdd_coupon_list WHERE create_time >= '$start_time' AND create_time <= '$end_time'";
    $added_res = $cnSql->custom($added_sql, true);
    $added_count = intval($added_res[0]['count']);
    $added_amount = floatval($added_res[0]['amount']);
    
    // 统计使用 (状态为2且更新时间在当天的)
    // 注意：如果update_time也是今天，且status=2，则认为是今天使用的
    $used_sql = "SELECT COUNT(*) as count, SUM(cost) as amount FROM pdd_coupon_list WHERE status=2 AND update_time >= '$start_time' AND update_time <= '$end_time'";
    $used_res = $cnSql->custom($used_sql, true);
    $used_count = intval($used_res[0]['count']);
    $used_amount = floatval($used_res[0]['amount']);
    
    // 更新统计表
    $sql = "INSERT INTO pdd_coupon_daily_statis (date, added_count, added_amount, used_count, used_amount) 
            VALUES ('$date', $added_count, $added_amount, $used_count, $used_amount) 
            ON DUPLICATE KEY UPDATE 
            added_count = $added_count, 
            added_amount = $added_amount, 
            used_count = $used_count, 
            used_amount = $used_amount";
    $cnSql->custom($sql);
    
    $outJson->code = 0;
    $outJson->msg = "统计完成";
    $outJson->data = [
        "date" => $date,
        "added_count" => $added_count,
        "added_amount" => $added_amount,
        "used_count" => $used_count,
        "used_amount" => $used_amount
    ];
    
    echo json_encode($outJson);
}

/**
 * @name 获取优惠券每日统计
 */
if($uri == "/api/token/coupon/statis"){
    $days = isset($_GET['days']) ? intval($_GET['days']) : 7;
    $start_date = date("Y-m-d", strtotime("-$days days"));
    
    $data = $cnSql->custom("SELECT * FROM pdd_coupon_daily_statis WHERE date >= '$start_date' ORDER BY date ASC", true);
    
    // 如果没有数据，返回空数组，前端处理
    $outJson->data = $data ?: [];
    $outJson->code = 0;
    
    echo json_encode($outJson);
}

/**
 * 获取优惠券列表，按面额降序排列
 */
if($uri == "/api/token/coupon/list"){
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
    $offset = ($page - 1) * $limit;
    
    // 获取优惠券列表，按cost降序排序
    $data = $cnSql->custom("SELECT id, pdd_uid, cost, status FROM pdd_coupon_list where status=0 ORDER BY cost DESC LIMIT $offset, $limit");
    $total = $cnSql->total("pdd_coupon_list", "status=0");
    
    // 计算总金额
    $total_cost_result = $cnSql->custom("SELECT SUM(cost) as total_cost FROM pdd_coupon_list where status=0");
    $total_cost = $total_cost_result[0]['total_cost'] ?: 0;
    
    // 统计各面额优惠券数量，取数量最多的前5名
    $face_value_stats = $cnSql->custom("SELECT cost, COUNT(*) as count FROM pdd_coupon_list WHERE status=0 GROUP BY cost ORDER BY count DESC LIMIT 5", true);
    
    $outJson->data = $data;
    $outJson->count = $total;
    $outJson->total_cost = $total_cost;
    $outJson->face_value_stats = $face_value_stats; // 新增面额统计字段
    $outJson->code = 0;
    $outJson->page = $page;
    $outJson->limit = $limit;
    
    echo json_encode($outJson);
}

?>