<?php

function get_province_phone($province){
    global $cnSql;
    $data = $cnSql->read_all("addr_phone_number_province","province='".$province."'");
    $index = rand(0,count($data)-1);
    return $data[$index]['number'];
}

function get_rand_country($type){
    global $cnSql;
    $data = $cnSql->read_all("addr_landmark_list",'type='.$type);
    $index = rand(0,count($data)-1);
    return $data[$index]['landmark'];
}
//随机号牌
function rand_num_text(){
    $num = rand(1,23)."0".rand(1,5);
    
    $text = rand(1,3);
    if($text == 1){
        return $num."号";
    }
    if($text == 2){
        return $num."室";
    }
    if($text == 3){
        return $num;
    }
}

//随机楼名
function rand_lou_text(){
    $num = rand(1,30);
    $text = rand(1,3);
    if($text == 1){
        return $num."栋";
    }
    if($text == 2){
        return $num."号楼";
    }
    if($text == 3){
        return $num."楼";
    }
    if($text == 3){
        return $num."#";
    }
}
function rand_direction(){
    $index = rand(1,14);
    if($index == 1){
        return '西门';
    }
    if($index == 2){
        return '南门';
    }
    if($index == 3){
        return '北门';
    }
    if($index == 4){
        return '东门';
    }
    if($index == 5){
        return '西区';
    }
    if($index == 6){
        return '南区';
    }
    if($index == 7){
        return '北区';
    }
    if($index == 8){
        return '东区';
    }
    if($index == 9){
        return '对面';
    }
    if($index == 10){
        return '正对面';
    }
    if($index == 11){
        return '斜对面';
    }
    if($index == 12){
        return '旁';
    }
    if($index == 13){
        return '隔壁';
    }
    if($index == 14){
        return '东边';
    }
}


if($uri == "/api/pdd/public/addr/create"){
    $province_id = $_GET['province_id'];
    $your_ip = $cnNl->getIp();
    $ip = $cnNl->getIp();
    if(intval($province_id)<=1){
        $data = $cnSql->read_all("pdd_country_list","parent_id=1");
    }else{
        $data = $cnSql->read_all("pdd_country_list","region_id=".$province_id);
    }


    $index = rand(0,count($data)-1);
    $province_name = $data[$index]['region_name'];
    $province_id = $data[$index]['region_id'];
    $data = null;
    $data = $cnSql->read_all("pdd_country_list","parent_id=".$province_id);
    $index = rand(0,count($data)-1);
    $city_name = $data[$index]['region_name'];
    $city_id = $data[$index]['region_id'];
    $data = $cnSql->read_all("pdd_country_list","parent_id=".$city_id);
    $index = rand(0,count($data)-1);
    $district_name = $data[$index]['region_name'];
    $district_id = $data[$index]['region_id'];
    $data = $cnSql->read_all("pdd_country_list","parent_id=".$district_id);
    $index = rand(0,count($data)-1);
    $street = $data[$index]['region_name'];


    $name_left = "王李张刘陈杨赵黄周吴徐孙胡朱高林何郭马罗梁宋郑谢韩唐冯于董萧程曹袁邓许傅沈曾彭吕苏卢蒋蔡贾丁薛叶潘杜戴夏钟汪田任姜范方石姚谭陆郝孔毛江史孟段雷尹施陶洪牛韦向岳莫祝涂祁关欧成阳宁";

    //$phoneInfo =  $cnSql->read_only("nlxp_phone_gsd","1=1");
    $nameArr = "王李张刘陈杨赵黄周吴徐孙胡朱高林何郭马罗梁宋郑谢韩唐冯于董萧程曹袁邓许傅沈曾彭吕苏卢蒋蔡贾丁魏薛叶阎余潘杜戴夏钟汪田任姜范方石姚谭廖邹熊金陆郝孔崔康毛邱秦江史顾侯邵孟龙万段雷钱汤尹黎易常武乔贺赖龚文庞樊兰殷施陶洪翟安颜倪严牛温芦季俞章鲁葛伍韦申尤毕聂丛焦向柳邢路岳齐沿梅莫庄辛管祝左涂谷祁时舒耿牟卜肖詹关苗凌费纪靳盛童欧甄项曲成游阳裴席卫查屈鲍位覃霍翁隋植甘景薄单包司柏宁柯阮桂闵欧阳解强柴华车冉房边净阴闫佘骆付代麦容悲初瞿褚班全名井米东储党从艾苻厉岑燕吉冷仇伊首郁娄楚邝历狄简胥连帅封危支原滕苑信索栗官沙池藏师国巩刁茅杭巫居窦皮戈麻饶习巴旷宗荆荣孝蔺廉员西寇刃见底区郦卓琚续朴蒙敖花应喻冀尚顿菅嵇雒弓忻权谌卿扈海冼伦鹿宿山桑达么智宣尉迟东方幺郎农戚屠楼步鞠仲尉蓝招攀栾籍寿邬荚税逄加勾由福缑钦鲜于但邸逢况鄢古乐斯钮盖旦毅邰哈鄂商英迟仝亓玄黑腾晏禹诸苟湛殳亢奉占闻粟种匡宾劳申屠伏过水真宇巢计羌相辜展丑银丰矫上昝绳臧舍郅布乌衣来恒那满门司徒皋旺公言藤释尧缪干靖渠契晋六束良鹗贝邴沃竺扬励归上官荃焉多都果郜隆诸葛令狐慕礼祖力朗撖修呼富明站冶茹禚笪云平弋候尔姬宝畅冒邾延禅浦敬南巍补";

    $index = rand(0,strlen($name_left)/3);
    $name = substr($name_left,$index*3,3); 
    if(rand(1,100)<=15){
        $index = rand(0,3);
        if($index == 0){
            $name = $name . '女士';
        }
        if($index == 1){
            $name = $name . '小姐';
        }
        if($index == 2){
            $name = $name . '先生';
        }
        if($index == 3){
            $name = $name . '生';
        }
    }else{
    for($i=0;$i<rand(1,2);$i++){
        $index = rand(0,strlen($nameArr)/3);
        $name = $name . substr($nameArr,$index*3,3); 
        } 
    }

    $type = 0;
    $data = $cnSql->read_all("addr_landmark_list",'type='.$type);
    $index = rand(0,count($data)-1);
    $landmark = $data[$index]['landmark'];
    //商场
    if($type == 0){
        $index = rand(1,4);
        if($index == 1){
            //商场 + 楼 + 房号
            $addr = $landmark . rand_lou_text() . rand_num_text();
        }
        if($index == 2){
            //商场 + 方向
            $addr = $landmark . rand_direction();
        }
        if($index == 3){
            //路名 + 商场名
            $addr = get_rand_country(4) . $landmark;
        }
        if($index == 4){
            //路名 + 商场名 + 方向
            $addr = get_rand_country(4) . $landmark. rand_direction();
        }
        
        
    }
    //小区
    if($type == 1){
        $addr = $landmark . rand_lou_text() . rand_num_text();
    }
    //写字楼
    if($type == 2){
        $addr = $landmark . rand_lou_text() . rand_num_text();
    }
    //学校
    if($type == 3){
        $addr = $landmark . rand_direction();
    }
    //路名
    if($type == 4){
        $addr = $landmark . rand_num_text(). rand_direction();
    }







    while(strlen($mobile) != 11){
        
        
        $mobile = get_province_phone(substr($province_name,0,6));
        if(strlen($mobile) != 7){
            $phoneHead = array("137","182","150","152","186","181","180","155","159","158","157","133","131","134");
            $mobile = $phoneHead[rand(0,count($phoneHead)-1)].rand(1000,9999).rand(1000,9999);
        }else{
            $mobile = $mobile . rand(1000,9999);
        }
    
    }

    $outJson->province_name = $province_name;
    $outJson->city_name = $city_name;
    $outJson->district_name = $district_name;
    //$outJson->street_name = $street;
    $outJson->addr = $street.$addr;
    $outJson->province_id = $province_id;
    $outJson->city_id = $city_id;
    $outJson->district_id = $district_id;
    $outJson->name = $name;
    $outJson->mobile = $mobile;
    $outJson->your_ip = $your_ip;
    $outJson->your_province = $your_province;
    echo json_encode($outJson,JSON_UNESCAPED_UNICODE);

}


if($uri == "/api/pdd/addr/match"){
    $province = substr($_GET['province'],0,6);
    $city = substr($_GET['city'],0,6);
    $district = substr($_GET['district'],0,6);
    $addrInfo = $cnSql->read_only("pdd_country_list","parent_id=1 and region_name like '$province%'");
    if($addrInfo == null){
        $outJson->code = 501;
        $outJson->msg = "省份匹配失败:".$province;
        echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
        exit;
    }
    $province_id = $addrInfo['region_id'];
    $province_name = $addrInfo['region_name'];
    $addrInfo = $cnSql->read_only("pdd_country_list","parent_id=$province_id and region_name like '$city%'");
    if($addrInfo == null){
        $outJson->code = 501;
        $outJson->msg = "城市匹配失败:".$city;
        echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
        exit;
    }
    $city_id = $addrInfo['region_id'];
    $city_name = $addrInfo['region_name'];
    $addrInfo = $cnSql->read_only("pdd_country_list","parent_id=$city_id and region_name like '$district%'");
    if($addrInfo == null){
        $outJson->code = 501;
        $outJson->msg = "地区匹配失败:".$district;
        echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
        exit;
    }
    $district_id = $addrInfo['region_id'];
    $district_name = $addrInfo['region_name'];
    $outJson->code = 0;
    $outJson->msg = "匹配成功";
    $outJson->province_id = $province_id;
    $outJson->city_id = $city_id;
    $outJson->district_id = $district_id;
    $outJson->province_name = $province_name;
    $outJson->city_name = $city_name;
    $outJson->district_name = $district_name;
    
    echo json_encode($outJson,JSON_UNESCAPED_UNICODE);
}
