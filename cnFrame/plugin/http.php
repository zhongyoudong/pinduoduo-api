<?php


class ehttp{
    public $ch;
    public $method = "GET";
    public $url = "";
    public $headers_arr = array();
    public $status_code = "0";

    function open($method,$url){
        $this->method = $method;
        $this->ch = curl_init();
        curl_setopt($this->ch, CURLOPT_CUSTOMREQUEST,$method);
        curl_setopt($this->ch ,CURLOPT_URL,$url);
        curl_setopt($this->ch ,CURLOPT_HEADER,1);
        curl_setopt($this->ch ,CURLOPT_RETURNTRANSFER,1);
        curl_setopt($this->ch,CURLOPT_TIMEOUT,30);
    }


    function setHeader($key,$val){
        $this->headers_arr[$key] = $val;
    }

    function setCookie($cookie){
        curl_setopt($this->ch,CURLOPT_COOKIE,$cookie);
    }

    function setUserAgent($useragent){
        $this->headers_arr["user-agent"] = $useragent;
    }

    //设置类型
    function setContentType($type){
        $this->headers_arr["content-type"] = $type;
    }

    function getHeaders(){
        $headers = [];
        foreach ($this->headers_arr as $key => $val){
            $headers[] = $key . ": " . $val;
        }
        return $headers;
    }

    //禁止 重定向
    function setRedirect($redirect){
        $this->redirect = $redirect;
    }
        

    //设定代理
    function setProxy($proxyIp){
        $arr = explode(":",$proxyIp);
        curl_setopt($this->ch, CURLOPT_PROXY,$arr[0]);
        curl_setopt($this->ch, CURLOPT_PROXYPORT, $arr[1]);
        curl_setopt($this->ch, CURLOPT_PROXYTYPE, CURLPROXY_HTTP);
    }

    //提交请求
    function send($data = null){
        $this->setHeader("Accept", "*/*");
        $this->setHeader("Accept-Language", "zh-cn");
        curl_setopt($this->ch,CURLOPT_HTTPHEADER,$this->getHeaders());
        if ($ssl){
            curl_setopt($this->ch,CURLOPT_SSL_VERIFYHOST,2);
            curl_setopt($this->ch,CURLOPT_SSL_VERIFYPEER,FLASE);
		}
        if($this->method == "POST"){
            curl_setopt($this->ch,CURLOPT_POSTFIELDS,$data);
		    curl_setopt($this->ch,CURLOPT_POST,1);
        }
        if($this->redirect){
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false); // 禁用自动重定向
        }

        
        curl_setopt($this->ch,CURLOPT_COOKIESESSION,true);
        $result = curl_exec($this->ch);
        $this->status_code = curl_getinfo($this->ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($this->ch, CURLINFO_HEADER_SIZE);
        $body = substr($result, $headerSize);
        $this->ret_headeres = substr($result,0,$headerSize);
        $result = $body;
        curl_close($this->ch);
        return $result;
    }

    function getallheaders(){
        return $this->ret_headeres;
    }

    function getCookie(){
        preg_match_all('/Set-Cookie:\s*([^;]*)/mi', $this->ret_headeres, $matches);
        $cookies = implode('; ', $matches[1]);
        return $cookies;
    }

}




?>