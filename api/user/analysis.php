<?php


/**
 * @desc 提供用户的收费解析接口
 */

 if($uri == "/time/now"){
    $outJson->time = time();
    echo json_encode($outJson);
 }
 

//获取商品接口sku(提交商品ID模式)
if($uri == "/api/pdd/sku"){

    

    $wait_user_timeout = 8;
    $wait_analy_timeout = 8;
    $startTime = round(microtime(true) * 1000);
    $goods_id = $_GET['goods_id'];
    $token = $_GET['token'];
    $source = $_GET['source'];//通道，
    $format = $_GET['format'];//格式
    $force = $_GET['force'];//强制执行（不使用缓存）
    if(!is_numeric($goods_id) || strlen($goods_id)<5){
        $outJson->code = 800;
        $outJson->msg = "GoodsId is Error";
        echo json_encode($outJson);
        exit;
    }

    if(!$format || $format == "null"){
        $format = "raw";
    }
    if(!$source || $source == "null"){
        $source = "normal";
    }

    //解析通道直接强制默认的了(网页API接口的恢复了，不能使用强制的了！)
    //$source = "normal";

    
    $timeout = intval($_GET['timeout']);
    if(intval($timeout)>120){
        $timeout = 120;
    }
    if(intval($timeout)<20){
        $timeout = 20;
    }

    //限制并发数，根据 token
    $redisKey = "pdd:sku:token:".$token;
    if ($redis->exists($redisKey)) {
        $outJson->code = 300;
        $outJson->msg = "并发过高"; 
        echo json_encode($outJson);
        exit;
    }
    $redis->set($redisKey, 1);
    $redis->pexpire($redisKey, 10);
  


    $redisKey = "pdd:order:token:".$token;
    if ($redis->exists($redisKey)) {
        $where = "id=".$redis->get($redisKey);
    }else{
        $where = "order_token='$token'";
    }

    //计算他的点数。
    $ip_address = $cnNl->getIp();
    $start_milliseconds = round(microtime(true) * 1000);
    $orderInfo = $cnSql->read_only("api_order_list",$where);
    if(!$orderInfo){
        $outJson->code = 404;
        $outJson->msg = "凭证无效"; 
        $outJson->desc = "凭证无效"; 
        if($_GET['gzip'] == "1"){
            header('Content-Encoding: gzip');
            $compressedContent = gzencode(json_encode($outJson));
            echo $compressedContent;
    
        }else{
            echo json_encode($outJson);
        }

        exit;
    }else{
        $redis->set($redisKey, $orderInfo['id']);
        $redis->pexpire($redisKey, 60000);
    }
    //并发限制
    /*
    $redisKey = "pdd:sku:analy:".$orderInfo['id'];
    if ($redis->exists($redisKey)) {
        #$redis->del($redisKey);
        $outJson->code = 400;
        $outJson->msg = "并发数过高"; 
        $outJson->desc = "并发数过高"; 

        if($_GET['gzip'] == "1"){
            //ob_start();
            header('Content-Encoding: gzip');
            $compressedContent = gzencode(json_encode($outJson));
            echo $compressedContent;
            // ob_end_flush();
    
        }else{
            echo json_encode($outJson);
        }

        exit;
       
       
    }else{
        if($orderInfo['id'] != 342){
            $redis->set($redisKey, 1);
            $redis->pexpire($redisKey, 300);
        }
    }
    
    */
    
  

    $speedJson->checkOrder = (round(microtime(true) * 1000)) - $start_milliseconds;
    if($orderInfo['invo_num']<=0){
        $outJson->msg = "可用余额不足";
        $outJson->code = 500;
    }else{
        $start_milliseconds = round(microtime(true) * 1000);
        $filename = "goods_details/".$goods_id.".json";
        //如果不使用强制获取护具，则判断缓存时间是否已过期
        //$force != "1" and （偷偷用缓存）
        if($force != "1" and file_exists($filename)){
            $fileCreationTime = filectime($filename); // 获取文件创建时间戳
            $currentTime = time(); // 获取当前时间戳
            $timeDifference = $currentTime - $fileCreationTime; // 计算时间差
            
            //不超过12个小时
            //$timeDifference = 0;
           if($timeDifference <= 12*3600){

                $data = file_get_contents("goods_details/".$goods_id.".json");
                if(strpos($data,"initDataObj")>0){
                    $outJson->format = "html";
                }
                if(strpos($data,"server_time")>0){
                    $outJson->format = "api";
                }
                if(strpos($data,"推荐以下相似")>0 | strpos($data,"不存在")>0){
                    $outJson->code = 501;
                    $outJson->data = json_decode($data);
                    $outJson->msg = "商品不存在";
                }else{
                    $shopJson = json_decode($data);
                    for($i=0;$i<count($shopJson->sku);$i++){
                        unset($shopJson->sku[$i]->price_display);
                    }
                    $speedJson->fileRead = (round(microtime(true) * 1000)) - $start_milliseconds;
                    $outJson->cache_time = date("Y-m-d H:i:s",$fileCreationTime);
                    $outJson->msg = "SUCCESS";
                    if($format == "analy"){
                        $outJson->analy = json_decode(pinduoduoGoodsDataConvert($data));
                    }
                    $outJson->data = $shopJson;
                    $outJson->code = 0;
                }

                $start_milliseconds = round(microtime(true) * 1000);
                //$cnSql->lock("api_order_list");
                $speedJson->lockOrderTime = (round(microtime(true) * 1000)) - $start_milliseconds;
                //更新点数
                $cnSql->custom("UPDATE api_order_list set invo_num = invo_num - 1 where id = ".$orderInfo['id']); 
                $orderInfo = $cnSql->read_only("api_order_list","id=".$orderInfo['id']);

                //添加用户的调用日志，方便后续查询情况！
                $inOrder['user_id'] = $orderInfo['user_id'];
                $inOrder['goods_id'] = $goods_id;
                $inOrder['import_time'] = date("Y-m-d H:i:s",time());
                $inOrder['cache_time'] = date("Y-m-d H:i:s",time());
                $inOrder['ip_address'] = $ip_address;
                $inOrder['invo_num_list'] = $orderInfo['invo_num'];
                $inOrder['order_id'] = $orderInfo['id'];
                $inOrder['order_type'] = $APITYPE_PDD_SKU;
                $history_id = $cnSql->insert_json("api_order_logs",$inOrder);

                $speedJson->updateOrder = (round(microtime(true) * 1000)) - $start_milliseconds;
                $outJson->amount = $orderInfo['invo_num'];
                $outJson->speed = $speedJson;
                $outJson->history_id = $history_id;

             

                //记录缓存命中
                $inCache['create_time'] = date("Y-m-d H:i:s",time());
                $inCache['order_id'] = $orderInfo['id'];
                $inCache['goods_id'] = $goods_id;
                $inCache['user_id'] = $orderInfo['user_id'];
                $cnSql->insert_json("pdd_goods_cache_repeat",$inCache);

                if($_GET['gzip'] == "1"){
                    //ob_start();
                    header('Content-Encoding: gzip');
                    $compressedContent = gzencode(json_encode($outJson));
                    echo $compressedContent;
                   // ob_end_flush();
            
                }else{
                    echo json_encode($outJson);
                }

                exit;
           }
            

        }

        ini_set("max_input_time",$timeout);
        $inOrder['import_time'] = date("Y-m-d H:i:s",time());
        unlink("goods_details/".$goods_id.".json");
        $analy_error = false;
        //添加要解析的商品ID
        $inGoods['goods_id'] = $goods_id;
        $inGoods['cache'] = 0;
        $inGoods['import_time'] = date("Y-m-d H:i:s",time());;
        $inGoods['history_id'] = $orderInfo['id'];
        $inGoods['format_type'] = "raw";
        $inGoods['analy_type'] = $source;
        $inGoods['token_id'] = $orderInfo['id'];
        $inGoods['insert_time'] = time();
        $inGoods['priority'] = $orderInfo['priority'];//解析优先级
        $start_milliseconds = round(microtime(true) * 1000);
        $sql_id = $cnSql->insert_json("api_goods_cache",$inGoods);
        $speedJson->insertGoodsCache = (round(microtime(true) * 1000)) - $start_milliseconds;
        $start_milliseconds = round(microtime(true) * 1000);
        
        //记录商品被用户获取的时间
        $cacheReadMilliseconds = 0;
        $desc = "time out";

        //总等待时长循环！
        while(round(microtime(true) * 1000) - $start_milliseconds < $timeout *1000){
            if(is_file("goods_details/".$goods_id.".json")){
                break;
            }

            $goodsCache = $cnSql->read_only("api_goods_cache","id=$sql_id");
            usleep(330000);

            //如果超过5秒依然没人读取，直接返回失败
            if(round(microtime(true) * 1000) - $start_milliseconds > $wait_user_timeout * 1000){
                if($goodsCache['cache'] == "0"){
                    $desc = "not user analy";
                    $analy_error = true;
                    break;
                }
            }
            
            //记录商品被读取后5秒没返回数据则直接失败
            if($goodsCache['cache'] == "2"){
                if($cacheReadMilliseconds==0){
                    $cacheReadMilliseconds = round(microtime(true) * 1000);
                }else if(round(microtime(true) * 1000) - $cacheReadMilliseconds>($wait_analy_timeout * 1000)){
                    $desc = "user analy time out, id:".$goodsCache['analy_user_id'];
                    $analy_error = true;
                    break;
                }
            }

            //解析反馈用户解析失败失败（如遇到风控等原因)
            if($goodsCache['cache'] == "3"){
                $desc = "user analy error:".(round(microtime(true) * 1000) - $cacheReadMilliseconds);
                $analy_error = true;
                break;
            }
            
            
        }

        
        $speedJson->waitGoodsResult = (round(microtime(true) * 1000)) - $start_milliseconds;
        if(strpos($data,"initDataObj")>0){
            $outJson->format = "html";
        }
        if(strpos($data,"server_time")>0){
            $outJson->format = "api";
        }
     

        //尝试读取结果并返回
        if(is_file("goods_details/".$goods_id.".json") && filesize("goods_details/".$goods_id.".json")>20){
            $data = file_get_contents("goods_details/".$goods_id.".json");
            if(strpos($data,"initDataObj")>0){
                $outJson->format = "html";
            }
            if(strpos($data,"server_time")>0){
                $outJson->format = "api";
            }
            
            if(strpos($data,"推荐以下相似")>0 | strpos($data,"不存在")>0){
                $outJson->code = 501;
                $outJson->data = json_decode($data);
                $outJson->msg = "商品已售罄";
            }else{
                $shopJson = json_decode($data);
                for($i=0;$i<count($shopJson->sku);$i++){
                    unset($shopJson->sku[$i]->price_display);
                }
                
               
                $outJson->msg = "SUCCESS";
                $outJson->data = $shopJson;
                //$outJson->raw = $data;
                if($format == "analy"){
                    $outJson->analy = json_decode(pinduoduoGoodsDataConvert($data));
                }
                $outJson->code = 0;
            }
            
           

            //解析成功的才进行计费！
            
            $start_milliseconds = round(microtime(true) * 1000);
            //$cnSql->lock("api_order_list");
            $speedJson->lockOrderTime = (round(microtime(true) * 1000)) - $start_milliseconds;

            //更新点数
            $cnSql->custom("UPDATE api_order_list set invo_num = invo_num - 1 where id = ".$orderInfo['id']); 
            $orderInfo = $cnSql->read_only("api_order_list","id=".$orderInfo['id']);
         

            //添加用户的调用日志，方便后续查询情况！
            $inOrder['user_id'] = $orderInfo['user_id'];
            $inOrder['goods_id'] = $goods_id;
            $inOrder['import_time'] = date("Y-m-d H:i:s",time());
            $inOrder['cache_time'] = date("Y-m-d H:i:s",time());
            $inOrder['ip_address'] = $ip_address;
            $inOrder['invo_num_list'] = $orderInfo['invo_num'];
            $inOrder['order_id'] = $orderInfo['id'];
            $inOrder['order_type'] = $APITYPE_PDD_SKU;
            $print = false;
            if($orderInfo['id'] == "42"){
                $print = true;
            }
            $history_id = $cnSql->insert_json("api_order_logs",$inOrder,$print);
            if($orderInfo['id'] == "42"){
                $outJson->sql = $cnSql->getInsertSql();
            }
            
            $outJson->history_id = $history_id;
            $outJson->amount = $orderInfo['invo_num'];
            $speedJson->updateOrder = (round(microtime(true) * 1000)) - $start_milliseconds;
            

        }else{
            //如果解析失败立即从队列删除
            $start_milliseconds = round(microtime(true) * 1000);
            //$upDel['cache'] = 3;
            //$upDel['cache_time'] = date("Y-m-d H:i:s",time());
            //$cnSql->update_json("api_goods_cache",$upDel,"id=$sql_id");
            $cnSql->delete("api_goods_cache","id=$sql_id");
            $speedJson->deleteGoods = (round(microtime(true) * 1000)) - $start_milliseconds;
            $outJson->msg = "time out";
            $outJson->desc = $desc;
            $outJson->code = 400;
            //$outJson->raw = file_get_contents("goods_details/".$goods_id.".json");
        }

        
    }


    
    $endTime = (round(microtime(true) * 1000));
    $duration = ($endTime - $startTime);
   // 将消耗时间写入 Redis，设置过期时间为5分钟
    $redis = new Redis();
    $redis->pconnect("127.0.0.1", 6379, 0, NULL, 0, 0);
    $redisKey = 'api:analy:pddSKU_time:' . uniqid(); // 可以根据实际情况生成唯一键
    $redis->set($redisKey, $duration, 120); // 过期时间为120秒（2分钟）
    $speedJson->Interface = $duration;
    $outJson->speed = $speedJson;
    if($_GET['gzip'] == "1"){
        //ob_start();
        header('Content-Encoding: gzip');
        $compressedContent = gzencode(json_encode($outJson));
        echo $compressedContent;
       // ob_end_flush();

    }else{
        echo json_encode($outJson);
    }
    
}


//统计需要解析的数量
if($uri == "/api/pdd/goods/cache/total"){
    $total = $cnSql->total("api_goods_cache","cache=0");
    $outJson->total = $total;
    $outJson->code = 0;
    $outJson->msg = "SUCCESS";
    echo json_encode($outJson);
}

//清空缓存数据
if($uri == "/api/pdd/history/clear"){
    $cnSql->delete("api_goods_cache","1=1");
    $outJson->code = 0;
    $outJson->msg = "SUCCESS";
    echo json_encode($outJson);
}


//获取1条需要解析的数据（测试）
if($uri == "/api/pdd/goods/cache/not/test"){
    $startTime = round(microtime(true) * 1000);
    $where_request_analy_type = " and (analy_type='h5' or analy_type='normal')";
    $startTime2 = round(microtime(true) * 1000);
    $cnSql->lock("api_goods_cache");
    $speedJson->lockTable = (round(microtime(true) * 1000)) - $startTime2;
    $startTime2 = round(microtime(true) * 1000);
    $total = $cnSql->custom("select id,goods_id,format_type,analy_type from api_goods_cache where cache=0 $where_request_analy_type limit 1",true)[0];
    $speedJson->readGoods = (round(microtime(true) * 1000)) - $startTime2;
    if($total){
        $outJson->data = $total;
        $outJson->code = 0;
        $outJson->msg = "SUCCESS";
        $startTime2 = round(microtime(true) * 1000);
        $up['cache'] = 2;
        $cnSql->update_json("api_goods_cache",$up,"id=".$total['id']);
        $speedJson->updateGoods = (round(microtime(true) * 1000)) - $startTime2;
    }else{
        $outJson->code = 404;
        $outJson->msg = "没有需要解析的数据";
    }

   $endTime = (round(microtime(true) * 1000));
   $duration = ($endTime - $startTime);
   $speedJson->Interface = (round(microtime(true) * 1000)) - $startTime;
    $outJson->speed = $speedJson;
    echo json_encode($outJson);
}



//统计需要解析的数量
if($uri == "/api/pdd/goods/cache/not/analy/total"){
    $total = $cnSql->custom("select count(id) as total from api_goods_cache where cache=0",true)[0]['total'];
    $outJson->total = $total;
    $outJson->code = 0;
    $outJson->msg = "SUCCESS";
    echo json_encode($outJson);
}


//获取1条需要解析的数据
if($uri == "/api/pdd/goods/cache/not"){

    $bind_token_id = $_GET['bind_token_id'];
    $analy_user_id = $_GET['user_id'];
    // 获取当前时间的小时部分
    $currentHour = date('H');


    $startTime = round(microtime(true) * 1000);
    $request_analy_type = $_REQUEST['request_analy_type'];
    if(!$request_analy_type or $request_analy_type == "normal"){
        $where_request_analy_type = "";
    }else{
        $where_request_analy_type = " and (analy_type='$request_analy_type' or analy_type='normal')";
    }

    if(intval($bind_token_id)>0){
        $where_request_analy_type .= " and (token_id=$bind_token_id)";
    }
    
    
    $cnSql->lock("api_goods_cache");
    $total = $cnSql->custom("select token_id,id,goods_id,format_type,analy_type,insert_time from api_goods_cache where cache=0 $where_request_analy_type ORDER BY priority DESC,id DESC limit 1",true)[0];
    if($total){
        $outJson->data = $total;
        $outJson->code = 0;
        $outJson->msg = "SUCCESS";
        $up['cache'] = 2;
        $up['analy_user_id'] = $analy_user_id;
        $cnSql->update_json("api_goods_cache",$up,"id=".$total['id']);
    }else{
        $outJson->code = 404;
        $outJson->msg = "没有需要解析的数据";
    }

    $endTime = (round(microtime(true) * 1000));
    $duration = ($endTime - $startTime);
    // 将消耗时间写入 Redis，设置过期时间为5分钟
    $redis = new Redis();
    $redis->pconnect("127.0.0.1", 6379, 0, NULL, 0, 0);
    $redisKey = 'api:analy:getGoods_time:' . uniqid(); // 可以根据实际情况生成唯一键
    $redis->set($redisKey, $duration, 120); // 过期时间为120秒（2分钟）
    $outJson->speed = $duration;
   

   
    echo json_encode($outJson);
}

if($uri == "/api/pdd/speed/statis"){
    // 获取 Redis 中的所有键
    $redis = new Redis();
    $redis->pconnect("127.0.0.1", 6379, 0, NULL, 0, 0);
    $keys = $redis->keys('api:analy:getGoods_time:*');

    $totalDuration = 0;
    $totalRequests = 0;
    $maxDuration = 0;

    // 遍历所有键，计算总消耗时间、请求数和最大消耗时间
    foreach ($keys as $key) {
        $duration = $redis->get($key);
        $totalDuration += $duration;
        $totalRequests++;
        $maxDuration = max($maxDuration, $duration);
    }

    // 计算平均消耗时长
    $averageDuration = ($totalRequests > 0) ? ($totalDuration / $totalRequests) : 0;
    $outJson->goodsReadTimeMax = $maxDuration;
    $outJson->goodsReadTimeAverage = $averageDuration;



    $keys = $redis->keys('api:analy:pddSKU_time:*');

    $totalDuration = 0;
    $totalRequests = 0;
    $maxDuration = 0;
    // 遍历所有键，计算总消耗时间、请求数和最大消耗时间
    foreach ($keys as $key) {
        $duration = $redis->get($key);
        $totalDuration += $duration;
        $totalRequests++;
        $maxDuration = max($maxDuration, $duration);
    }

    // 计算平均消耗时长
    $averageDuration = ($totalRequests > 0) ? ($totalDuration / $totalRequests) : 0;
    $outJson->SkuTimeMax = $maxDuration;
    $outJson->SkuAverage = $averageDuration;
    echo json_encode($outJson);
}




//获取1条需要解析的数据
if($uri == "/api/pdd/goods/cache/not2"){
    $request_analy_type = $_REQUEST['request_analy_type'];
    if(!$request_analy_type or $request_analy_type == "normal"){
        $where_request_analy_type = "";
    }else{
        $where_request_analy_type = " and (analy_type='$request_analy_type' or analy_type='normal')";
    }

    try{
        $conn = $cnSql->getConn();
        mysqli_begin_transaction($conn);
        $selectQuery = "select id,goods_id,format_type,analy_type from api_goods_cache where cache=0 $where_request_analy_type limit 1";
        $selectResult = mysqli_query($conn, $selectQuery);
        $data = mysqli_fetch_assoc($selectResult);
        if($data){
            // 更新数据的 cache 字段为 2
            $updateQuery = "UPDATE api_goods_cache SET cache = 2 WHERE id = ".$data['id'];
            $updateStatement = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($updateStatement, 'i', $data['id']);
            mysqli_stmt_execute($updateStatement);

            $outJson->data = $data;
            $outJson->code = 0;
            $outJson->msg = "SUCCESS";
        }
        

        // 提交事务
        mysqli_commit($conn);


    } catch (Exception $e) {
        // 如果发生异常，回滚事务
        mysqli_rollback($conn);
    } finally {
        // 关闭数据库连接
        mysqli_close($conn);
    }
   

    echo json_encode($outJson);
}


// //反馈解析结果
// if($uri == "/api/pdd/goods/cache/callback"){
//     $goods_id = $_GET['goods_id'];
//     $cache = $_GET['cache'];
//     $sql_id = $_GET['sql_id'];//用于取出当时的解析记录

//     $up['cache'] = 1;
//     $up['cache_time'] = date("Y-m-d H:i:s",time());
//     if($sql_id){
//          //更新状态
//          $cacheGoods = $cnSql->read_only("api_goods_cache","id=$sql_id");
//         if($cacheGoods){
//             $cnSql->update_json("api_goods_cache",$up,"id=$sql_id");
//             if(intval($cacheGoods['history_id'])>0){
//                 //给发起人反馈调用成功日志
//                 $up2['cache_time'] = $up['cache_time'];
//                 $cnSql->update_json("api_order_logs",$up2,"id=".$cacheGoods['history_id']);
//             }
//             $outJson->code = 0;
//             $outJson->msg = "SUCCESS";
//         }else{
//             $outJson->code = 500;
//             $outJson->msg = "该解析商品已超时或不存在";
//         }
       
        
      
//         $outJson->is_sql = "1";
//     }else if($goods_id){
//         //$cnSql->update_json("api_goods_cache",$up,"goods_id='$goods_id'");
//         $outJson->code = 401;
//         $outJson->msg = "无任务ID号";
//     }
   
//     echo json_encode($outJson);
// }


//反馈解析结果（新）
if($uri == "/api/pdd/goods/cache/callback/new"){
    
    stream_get_meta_data(STDIN);
    $startTime = (round(microtime(true) * 1000));
    $raw = file_get_contents("php://input");
    if(strlen($raw)<=0){
        $outJson->code = 800;
        $outJson->msg = "data is null";
        echo json_encode($outJson);
        exit;
    }
    $goods_id = $_GET['goods_id'];
    $cache = $_GET['cache'];
    $sql_id = $_GET['sql_id'];//用于取出当时的解析记录
    $up['cache'] = $cache;
    $up['cache_time'] = date("Y-m-d H:i:s",time());
    if($_GET['gzip'] == "1"){
        $raw = gzdecode($raw);
    }
    $retJson = json_decode($raw);   
    if($retJson!=null){
        $startTime2 = (round(microtime(true) * 1000));
        file_put_contents("goods_details/".$goods_id.".json",$raw);
        $speedJson->writeFile = (round(microtime(true) * 1000)) - $startTime2;
        if($sql_id){
            //更新状态
            $startTime2 = (round(microtime(true) * 1000));
            $cacheGoods = $cnSql->read_only("api_goods_cache","id=$sql_id");
            $speedJson->updateGoodsCache = (round(microtime(true) * 1000)) - $startTime2;
           if($cacheGoods['cache'] == "2"){
               $cnSql->update_json("api_goods_cache",$up,"id=$sql_id");
               if(intval($cacheGoods['history_id'])>0){
                   //给发起人反馈调用成功日志
                   $up2['cache_time'] = $up['cache_time'];
                   $startTime2 = (round(microtime(true) * 1000));
                   $cnSql->update_json("api_order_logs",$up2,"id=".$cacheGoods['history_id']);
                   $speedJson->updateOrder = (round(microtime(true) * 1000)) - $startTime2;
               }
               $outJson->code = 0;
               $outJson->msg = "SUCCESS";
           }else{
               $outJson->code = 500;
               $outJson->msg = "该解析商品已超时或不存在";
           }
           $speedJson->Interface = (round(microtime(true) * 1000)) - $startTime;
           $outJson->is_sql = "1";
           $outJson->speed = $speedJson;
       }else if($goods_id){
           //$cnSql->update_json("api_goods_cache",$up,"goods_id='$goods_id'");
           $outJson->code = 501;
           $outJson->msg = "无任务ID";
       }else{
            $outJson->code = 502;
            $outJson->msg = "数据错误";
       }
    }else{
        file_put_contents("goods_details_error/$goods_id.json",$raw);
        $outJson->code = 400;
        $outJson->raw = $raw;
        $outJson->msg = "格式错误";
    }
    echo json_encode($outJson);
}


//反馈解析结果（解析失败反馈）
if($uri == "/api/pdd/goods/cache/callback/error"){
    $task_id = $_GET['task_id'];//用于取出当时的解析记录
    $up['cache'] = "3";//反馈解析失败
    $up['cache_time'] = date("Y-m-d H:i:s",time());
    if($task_id){
        //更新状态
        $cacheGoods = $cnSql->read_only("api_goods_cache","id=$task_id");
        if($cacheGoods['cache'] == "2"){
            $cnSql->update_json("api_goods_cache",$up,"id=$task_id");
            $outJson->code = 0;
            $outJson->msg = "反馈解析失败成功";
        }else{
            $outJson->code = 500;
            $outJson->msg = "该解析商品已超时或不存在";
        }
    }else if($goods_id){
        //$cnSql->update_json("api_goods_cache",$up,"goods_id='$goods_id'");
        $outJson->code = 501;
        $outJson->msg = "无任务ID";
    }else{
        $outJson->code = 502;
        $outJson->msg = "数据错误";
    }
    echo json_encode($outJson);
}
