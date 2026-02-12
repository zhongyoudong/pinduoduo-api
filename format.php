<?php


function pinduoduoGoodsDataConvert($rawData){
    $retJson = json_decode($rawData,true);
    if(strpos($rawData,"initDataObj")>0){
        $sourceFormat = "h5";
    }
    if(strpos($rawData,"server_time")>0){
        $sourceFormat = "api";
    }
    $serverJson->sourceFormat = $sourceFormat;

    /**
     * 1、轮播图
     * 2、详情图
     * 3、SKU信息
     * 4、商品属性
     * 5、类目信息
     * 6、优惠券
     * 7、店铺活动（秒杀，折扣，限时限量等）
     * 8、发货时间
     * 9、是否包邮
     * 10、拼单数量
     * 11、评论数目
     */
    
     //================== 构造商品基本信息 ==================
     if($sourceFormat == "api"){
        $goodsJson->goods_id = $retJson['goods']['goods_id'];
        $goodsJson->goods_name = $retJson['goods']['goods_name'];
        $goodsJson->thumb_url = $retJson['goods']['thumb_url'];
        $goodsJson->grpup_id1 = $retJson['goods']['group'][0]['group_id'];
        $goodsJson->group_id2 = $retJson['goods']['group'][1]['group_id'];
        $goodsJson->sold_quantity = $retJson['goods']['sold_quantity'];
        $goodsJson->is_onsale = $retJson['goods']['is_onsale'];
        $goodsJson->activity_id = $retJson['activity_collection']['activity']['activity_id'];
        $goodsJson->cat_id = $retJson['goods']['cat_id'];
        $goodsJson->cat_id_1 = $retJson['goods']['cat_id_1'];
        $goodsJson->cat_id_2 = $retJson['goods']['cat_id_2'];
        $goodsJson->cat_id_3 = $retJson['goods']['cat_id_3'];
        $goodsJson->cat_id_4 = $retJson['goods']['cat_id_4'];
        $goodsJson->goods_sales = $retJson['goods']['side_sales_tip'];  //已拼数量
        $goodsJson->min_price = strval($retJson['price']['min_on_sale_group_price'] / 100);//最低价格（分模式）
        $goodsJson->review_num = $retJson['review']['review_data']['review_num'];
     }else{
        $goodsJson->goods_id = $retJson['store']['initDataObj']['goods']['goodsID'];
        $goodsJson->goods_name = $retJson['store']['initDataObj']['goods']['goodsName'];
        $goodsJson->thumb_url = $retJson['store']['initDataObj']['goods']['hdThumbUrl'];
        $goodsJson->grpup_id1 = $retJson['store']['initDataObj']['goods']['groupTypes'][0]['groupID'];
        $goodsJson->group_id2 = $retJson['store']['initDataObj']['goods']['groupTypes'][1]['groupID'];
        $goodsJson->sold_quantity = $retJson['store']['initDataObj']['goods']['propertyShowNum'];
        $goodsJson->is_onsale = $retJson['store']['initDataObj']['goods']['activity']['activityID'];        //暂无
        $goodsJson->activity_id = $retJson['store']['initDataObj']['goods']['activity']['activityID'];
        $goodsJson->cat_id = $retJson['store']['initDataObj']['goods']['catID'];
        $goodsJson->cat_id_1 = $retJson['store']['initDataObj']['goods']['catID1'];
        $goodsJson->cat_id_2 = $retJson['store']['initDataObj']['goods']['catID2'];
        $goodsJson->cat_id_3 = $retJson['store']['initDataObj']['goods']['catID3'];
        $goodsJson->cat_id_4 = $retJson['store']['initDataObj']['goods']['catID4'];
        $goodsJson->goods_sales = $retJson['store']['initDataObj']['goods']['sideSalesTip'];  //已拼数量
        $goodsJson->min_price = $retJson['store']['initDataObj']['goods']['minGroupPrice'];   //最低价格（元模式）
        $goodsJson->review_num = $retJson['store']['initDataObj']['oakData']['review']['reviewNum'];
     }

      //================== 构造店铺基本信息 ==================
      if($sourceFormat == "api"){
        $mallJson->mall_id =  $retJson['goods']['mall_id'];
        $mallJson->mall_name =  $retJson['mall_entrance']['mall_data']['mall_name'];
        $mallJson->goods_num =  $retJson['mall_entrance']['mall_data']['goods_num'];
        $mallJson->mall_sales =  $retJson['mall_entrance']['mall_data']['mall_sales'];
      }else{
        $mallJson->mall_id =  $retJson['store']['initDataObj']['mall']['mallId'];
        $mallJson->mall_name =  $retJson['store']['initDataObj']['mall']['mallName'];
        $mallJson->goods_num =  $retJson['store']['initDataObj']['mall']['goodsNum'];
        $mallJson->mall_sales =  $retJson['store']['initDataObj']['mall']['mallSales'];
      }

      // ================ 构造商品属性 =================
      if($sourceFormat == "api"){
        $goodsPropertyJson =  $retJson['goods']['goods_property'];
      }else{
        $goodsPropertyJson =  $retJson['store']['initDataObj']['goods']['goodsProperty'];
      }

      // ================== 构造商品轮播图与详情图 ===============
      if($sourceFormat == "api"){
        $topIndex = 0;
        $detailIndex = 0;

        for($i=0;$i<count($retJson['ui']['carousel_section']['picture_list']);$i++){
            $url = $retJson['ui']['carousel_section']['picture_list'][$i]['url'];
            $topGalleryJson[$topIndex]['url'] = $url;
            $topGalleryJson[$topIndex]['type'] = "image";
            $topIndex++;
        }

        //图片是倒序排放的。。
        for($i=0;$i<count($retJson['goods']['gallery']);$i++){
            $url = $retJson['goods']['gallery'][$i]['url'];
            $type  = $retJson['goods']['gallery'][$i]['type'];
            //type=2是主图
            if($type == 2){
                $detailGalleryJson[$detailIndex]['url'] = $url;
                $detailGalleryJson[$detailIndex]['type'] = "image";
                $detailIndex++;
            }
            //type=1是轮播图
            if($type == 1){
                $topGalleryJson[$topIndex]['url'] = $url;
                $topGalleryJson[$topIndex]['type'] = "image";
                $topIndex++;
            }
           
        }
        $topGalleryJson = array_reverse($topGalleryJson);
        $detailGalleryJson = array_reverse($detailGalleryJson);
      }else{
        $index = 0;
        if(count($retJson['store']['initDataObj']['goods']['videoGallery'])>0){
            $videoUrl = $retJson['store']['initDataObj']['goods']['videoGallery'][0]['url'];
            $topGalleryJson[$index]['url'] = $videoUrl;
            $topGalleryJson[$index]['type'] = "video";
            $index++;
        }
        for($i=0;$i<count($retJson['store']['initDataObj']['goods']['topGallery']);$i++){
            $url = $retJson['store']['initDataObj']['goods']['topGallery'][$i]['url'];
            $topGalleryJson[$index]['url'] = $url;
            $topGalleryJson[$index]['type'] = "image";
            $index++;
        }
        for($i=0;$i<count($retJson['store']['initDataObj']['goods']['detailGallery']);$i++){
            $url = $retJson['store']['initDataObj']['goods']['detailGallery'][$i]['url'];
            $detailGalleryJson[$i]['url'] = $url;
            $detailGalleryJson[$i]['type'] = "image";
        }
      }
   

      // ==================== 构造优惠券信息 =================
      if($sourceFormat == "api"){
        $index = 0;
        for($i=0;$i<count($retJson['sub_sections']['discount_pop_section']['data']['mall_promo_list']);$i++){
            $batch_sn = $retJson['sub_sections']['discount_pop_section']['data']['mall_promo_list'][$i]['batch_sn'];
            if($batch_sn){
                $discount = $retJson['sub_sections']['discount_pop_section']['data']['mall_promo_list'][$i]['discount'];
                $tag_desc = $retJson['sub_sections']['discount_pop_section']['data']['mall_promo_list'][$i]['tag_desc'];
                $display_type = $retJson['sub_sections']['discount_pop_section']['data']['mall_promo_list'][$i]['display_type'];
                $promotionJson[$index]['discount'] = $discount;
                $promotionJson[$index]['tag_desc'] = $tag_desc;
                $promotionJson[$index]['display_type'] = $display_type;
                $promotionJson[$index]['batch_sn'] = $batch_sn;
            }
        }

      }else{
        $index = 0;
        for($i=0;$i<count($retJson['store']['initDataObj']['oakData']['subSections']['discountPopSection']['data']['mallPromoList']);$i++){
            $batch_sn = $retJson['store']['initDataObj']['oakData']['subSections']['discountPopSection']['data']['mallPromoList'][$i]['batchSn'];
            if($batch_sn){
                $discount = $retJson['store']['initDataObj']['oakData']['subSections']['discountPopSection']['data']['mallPromoList'][$i]['minAmount'];
                $tag_desc = $retJson['store']['initDataObj']['oakData']['subSections']['discountPopSection']['data']['mallPromoList'][$i]['tagDesc'];
                $display_type = $retJson['store']['initDataObj']['oakData']['subSections']['discountPopSection']['data']['mallPromoList'][$i]['displayType'];
                $promotionJson[$index]['discount'] = $discount;
                $promotionJson[$index]['tag_desc'] = $tag_desc;
                $promotionJson[$index]['display_type'] = $display_type;
                $promotionJson[$index]['batch_sn'] = $batch_sn;
            }
        }
      }

        //===================== SKU构造 ===============
        if($sourceFormat == "api"){
            for($i=0;$i<count($retJson['sku']);$i++){
                $sku_id = $retJson['sku'][$i]['sku_id'];
                $sku_group_price = $retJson['sku'][$i]['group_price'];
                $sku_normal_price = $retJson['sku'][$i]['normal_price'];
                $sku_specs = $retJson['sku'][$i]['specs'];
                $sku_thumb_url = $retJson['sku'][$i]['thumb_url'];
                $quantity = $retJson['sku'][$i]['quantity'];
                $skuJson[$i]['sku_id'] = $sku_id;
                $skuJson[$i]['group_price'] = $sku_group_price;
                $skuJson[$i]['normal_price'] = $sku_normal_price;
                $skuJson[$i]['specs'] = $sku_specs;
                $skuJson[$i]['thumb_url'] = $sku_thumb_url;
                $skuJson[$i]['quantity'] = $quantity;
            }
        }else{
            for($i=0;$i<count($retJson['store']['initDataObj']['goods']['skus']);$i++){
                $sku_id = $retJson['store']['initDataObj']['goods']['skus'][$i]['skuId'];
                $sku_group_price = $retJson['store']['initDataObj']['goods']['skus'][$i]['groupPrice'] * 100;
                $sku_normal_price = $retJson['store']['initDataObj']['goods']['skus'][$i]['normalPrice'] * 100;
                $sku_specs = $retJson['store']['initDataObj']['goods']['skus'][$i]['specs'];
                $sku_thumb_url = $retJson['store']['initDataObj']['goods']['skus'][$i]['thumbUrl'];
                $quantity = $retJson['store']['initDataObj']['goods']['skus'][$i]['quantity'];
                $skuJson[$i]['sku_id'] = $sku_id;
                $skuJson[$i]['group_price'] = $sku_group_price;
                $skuJson[$i]['normal_price'] = $sku_normal_price;
                $skuJson[$i]['specs'] = $sku_specs;
                $skuJson[$i]['thumb_url'] = $sku_thumb_url;
                $skuJson[$i]['quantity'] = $quantity;
            }
 
        }

      //=============== 构造发货属性 ================
      if($sourceFormat == "api"){
        $free_shipping = 0;
        $sent_time = "360h";
        for($i=0;$i<count($retJson['service_promise']);$i++){
            $service_id = $retJson['store'][$i]['id'];
            $service_type = $retJson['store'][$i]['type'];
            $service_desc = $retJson['store'][$i]['desc'];
            if($service_id == 1){
                $free_shipping = 1;
            }
            if($service_id == 13){
                $sent_time = "48h";
            }
            if($service_id == 12){
                $sent_time = "24h";
            }
            $serviceJson['data'][$i]['id'] = $service_id;
            $serviceJson['data'][$i]['type'] = $service_type;
            $serviceJson['data'][$i]['desc'] = $service_desc;
        }
        $serviceJson['free_shipping'] = $free_shipping;
        $serviceJson['sent_time'] = $sent_time;
      }else{
        $free_shipping = 0;
        $sent_time = "360h";
        for($i=0;$i<count($retJson['store']['initDataObj']['goods']['mallService']['service']);$i++){
            $service_id = $retJson['store']['initDataObj']['goods']['mallService']['service'][$i]['id'];
            $service_type = $retJson['store']['initDataObj']['goods']['mallService']['service'][$i]['type'];
            $service_desc = $retJson['store']['initDataObj']['goods']['mallService']['service'][$i]['desc'];
            if($service_id == 1){
                $free_shipping = 1;
            }
            if($service_id == 13){
                $sent_time = "48h";
            }
            if($service_id == 12){
                $sent_time = "24h";
            }
            $serviceJson['data'][$i]['id'] = $service_id;
            $serviceJson['data'][$i]['type'] = $service_type;
            $serviceJson['data'][$i]['desc'] = $service_desc;
        }
        $serviceJson['free_shipping'] = $free_shipping;
        $serviceJson['sent_time'] = $sent_time;
      }

      $outJson->goods = $goodsJson;                 //商品信息
      $outJson->mall = $mallJson;                   //店铺信息
      $outJson->property = $goodsPropertyJson;      //商品属性
      $outJson->topGallery = $topGalleryJson;       //轮播图
      $outJson->detailGallery = $detailGalleryJson; //详情图
      $outJson->sku = $skuJson;                     //SKU
      $outJson->promotion = $promotionJson;         //优惠券
      $outJson->service = $serviceJson;             //发货属性
      $outJson->server = $serverJson;               //服务器信息

      
      return json_encode($outJson);

}


?>