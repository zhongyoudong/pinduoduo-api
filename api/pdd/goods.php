<?php


#获取商品详情(缓存)
if($uri == "/api/goods/details/cache"){
    $goods_id = str_replace(" ","",$_GET['goods_id']);
    $goods_id = str_replace(".","",$goods_id);
    $goods_id = str_replace("/","",$goods_id);
    $goods_id = str_replace("?","",$goods_id);
    $dirname = $_REQUEST['dir'];
    if($dirname == ""){
        $dirname = "goods_details";
    }else{
        //过滤防止XSS注入
        $dirname = str_replace(".","",$dirname);
        $dirname = str_replace("/","",$dirname);
        $dirname = str_replace("?","",$dirname);
    }


    if(is_file("$dirname/".$goods_id.".json")){
        $data = file_get_contents("$dirname/".$goods_id.".json");
        $retJson = json_decode($data);
        if($retJson != null){
            for($i=0;$i<count($retJson->sku);$i++){
                unset($retJson->sku[$i]->price_display);
            }
            $outJson->data = $retJson;
            $outJson->cache_time =  date("Y-m-d H:i:s",filectime("goods_details/".$goods_id.".json"));
            $outJson->analy = json_decode(pinduoduoGoodsDataConvert($data));
            $outJson->code = 0;

            
        }else{
            $outJson->code = 501;
            $outJson->msg = "analyError";
        }
    }else{
        $outJson->code = 404;
        $outJson->msg = "notGoodsCacheData";
    }
    echo json_encode($outJson);
}



//删除SKU缓存
if($uri == "/api/goods/details/delete"){
    $goods_id = $_GET['goods_id'];
    $goods_id = str_replace(".","",$goods_id);
    $goods_id = str_replace("/","",$goods_id);
    if(is_file("goods_details/".$goods_id.".json")){
        unlink("goods_details/".$goods_id.".json");
        $outJson->code = 0;
        $outJson->msg = "删除成功";
    }else{
        $outJson->code = 500;
        $outJson->msg = "文件不存在";
    }
    echo json_encode($outJson);
}



?>