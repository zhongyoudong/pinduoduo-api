<?php


/**
 * 统计解析列表
 */
if($uri == "/api/admin/analy/sku/analytics/statis/list"){
    $time = $_REQUEST['time'];

    if($time == "yesterday"){
        $where = "DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
    }
    if($time == "today" || $time == ""){
        $where = "CURDATE()";
    }
    

    $sql = "SELECT a.token_id, COUNT(*) AS analyCount,o.order_token,o.remake,o.user_id,o.invo_num FROM api_goods_cache AS a INNER JOIN api_order_list AS o ON a.token_id = o.id WHERE a.cache = 1 AND DATE(a.import_time) = $where GROUP BY a.token_id ORDER BY analyCount DESC";
    $ret = $cnSql->custom($sql,true);   
    $outJson->data = $ret;
    $outJson->code = 0;

    echo json_encode($outJson);
}


/**
 * 下载解析明细数据
 */
if($uri == "/api/admin/analy/download/list"){
    $time = $_GET['time'];
    if($time == "yesterday"){
        $where = "cache > 0 AND DATE(cache_time) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
    }
    if($time == "day"){
        $where = "cache > 0 AND DATE(cache_time) = CURDATE()";
    }
    
    $filename = "api_".date("Y-m-d",time())."解析明细数据";
    header("Content-type:application/octet-stream");
    header("Accept-Ranges:bytes"); 
    header("Content-Disposition:attachment;filename=$filename.txt"); 
    header("Expires:0"); 
    header("Cache-Control:must-revalidate,post-check=0,pre-check=0 "); 
    header("Pragma:public");
    $data = $cnSql->custom("SELECT id,goods_id FROM api_goods_cache where $where",true);
    for($i=0;$i<count($data);$i++){
        echo $data[$i]['id']."----".$data[$i]['goods_id']."\r\n";
    }

}

/**
 * 统计解析数据
 */
if($uri == "/api/admin/analy/sku/analytics/statis"){
    $sql = "SELECT a.token_id, COUNT(*) AS analyCount,o.order_token,o.remake,o.user_id FROM api_goods_cache AS a INNER JOIN api_order_list AS o ON a.token_id = o.id WHERE a.cache = 1 AND a.import_time >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY a.token_id ORDER BY analyCount DESC";
    $analyCount_today = $cnSql->total("api_goods_cache","cache = 1 AND DATE(import_time) = CURDATE()");
    $analyCount_today_a = $cnSql->total("api_order_logs","DATE(import_time) = CURDATE()");  #按实际扣量
    $analyCount_yesterday = $cnSql->total("api_goods_cache","cache = 1 AND DATE(import_time) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
    $analyCount_7day = $cnSql->total("api_goods_cache","cache = 1 AND import_time >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)");
    $analyCount_all = $cnSql->total("api_goods_cache","cache=1");
    $outJson->analyCount_today = $analyCount_today;
    $outJson->analyCount_yesterday = $analyCount_yesterday;
    $outJson->analyCount_7day = $analyCount_7day;
    $outJson->analyCount_all = $analyCount_all;
    $outJson->analyCount_today_a = $analyCount_today_a;
    $outJson->code = 0;
    echo json_encode($outJson);
}

/**
 * 统计解析数据
 */
if($uri == "/api/admin/analy/sku/analytics/repeat/statis"){
    #当日重复商品请求解析（白嫖）
    $analyRepeatCount = $cnSql->total("pdd_goods_cache_repeat","DATE(create_time) = CURDATE()");
    $analyRepeatCountYesterday = $cnSql->total("pdd_goods_cache_repeat","DATE(create_time) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
    $outJson->analyRepeatCount = $analyRepeatCount;
    $outJson->analyRepeatCountYesterday = $analyRepeatCountYesterday;
    $outJson->code = 0;
    echo json_encode($outJson);
}

?> 