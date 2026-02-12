<?php

/*
	快速执行sql
*/

	class sql {		

		function total($biao,$where){

			$ret = $this->custom("select count(id) as num from $biao where $where",true);
			$use_num = $ret[0]['num'];
	        return $use_num;
	    }

		function total_custom($sql){
	        $result = pdd_query($sql);
	        return pdd_num_rows($result);
	    }
		
		function getConn(){
			return pdd_getCon();
		}
		function lock($biao)
		{
			pdd_query("LOCK TABLES ".$biao." WRITE");
		}
		function unlock()
		{
			pdd_query("unlock tables");
		}
		function read_all($biao,$where)
		{
			$data = array();
			$result = pdd_query("SELECT * FROM ".$biao." where ".$where);
			while($row = pdd_fetch_array($result))
			{
				foreach ($row as $key => $value)
					{

						if(!is_numeric($key))
						{
						 	$str[$key] = $value;
						}
					}//获取所有字段信息
				array_push($data,$str);//插入到数组
			}
			return $data;
		}
		

		
		//读取指定表的指定数量数据
		function read($biao,$page,$limit,$where,&$return_total)
		{
			$s_index = (intval($page)-1) * $limit;
			$data = $this->custom("SELECT * FROM ".$biao." where $where limit $s_index,$limit",true);
			$ret = $this->custom("SELECT COUNT(id) AS total FROM $biao WHERE $where",true);
    		$return_total = intval(str_replace(",","",$ret[0]['total']));
			return $data;
		}
		

		function custom($sql,$isselect = true)
		{
			if($isselect)
			{
				$data = array();
				$result = pdd_query($sql);

				while($row = pdd_fetch_array($result))
				{
					foreach ($row as $key => $value)
						{

							if(!is_numeric($key))
							{
							 	$str[$key] = $value;
							}
						}//获取所有字段信息
					array_push($data,$str);//插入到数组
				}
				return $data;
			}
			
			return $result;

		}
		//按条件只读取一条数据
		function read_only($biao,$where)
		{
			$result = pdd_query("SELECT * FROM ".$biao." where ".$where.";");
			//pdd_query("UNLOCK TABLES");
			if($row = pdd_fetch_array($result))
			{
				foreach ($row as $key => $value)
				{
					if(!is_numeric($key))
					{
					 	$str[$key] = $value;
					}
				}//获取所有字段信息
				return $str;	
			}
			return null;
		}

	//模糊匹配数据：按字段内容包含源内容查找方式
		function read_like($biao,$ziduan,$str)
		{
			$result = pdd_query("SELECT * FROM ".$biao);
			if($row = pdd_fetch_array($result))
			{
				$tmp = $row[$ziduan];

				if(strpos($str,$tmp)!==false)
				{
					foreach ($row as $key => $value)
					{
						if(!is_numeric($key))
						{
						 	$str[$key] = urlencode($value);
						}
					}//获取所有字段信息
					return $str;	
				}

				
			}
			return null;
		}



		//json 键名作为字段名插入到指定数据表
		function insert_json($biao,$json,$print = false)
		{
			foreach ($json as $key => $value) {
			$sql1 = $sql1.$key.",";
			$sql2 = $sql2."'".$value."',";
			}
			$sql1 = substr($sql1,0,strlen($sql1)-1);
			$sql2 = substr($sql2,0,strlen($sql2)-1);
			if($print){
				$this->sql =  "INSERT INTO ".$biao." (".$sql1.")values(".$sql2.");";
			}
			
			pdd_query("INSERT INTO ".$biao." (".$sql1.")values(".$sql2.");");
			return  pdd_insert_id();

			

		}

		function getInsertSql(){
			return $this->sql;
		}

		//json 键名作为字段名更新到指定数据表
		function update_json($biao,$json,$where)
		{
			foreach ($json as $key => $value) {
			$sql = $sql.$key."='".$value."',";
			}
			$sql = substr($sql,0,strlen($sql)-1);
			//echo "UPDATE ".$biao." SET ".$sql." where ".$where;

			pdd_query("UPDATE ".$biao." SET ".$sql." where ".$where);
			return pdd_affected_rows();
			
		}

		//不同条件的数据更新，用法（json键名条件）  arr[0] = "id=1" ； arr[1] = "id=2"
		function update_json_json($biao,$json,$where_json)
		{
			foreach ($json as $key => $value) {
				$sql = $sql.$key."='".$value."',";
			}
			$sql = substr($sql,0,strlen($sql)-1);


			//数组json。。。
			for ($i=0;$i<count($where_json);$i++)
			{
				foreach ($where_json[$i] as $key => $value) {
					$where = $where . $key."='".$value."' and";
				}
				$where = substr($where,0,strlen($where)-3)."or ";
			}
			$where = substr($where,0,strlen($where)-3);

			pdd_query("UPDATE ".$biao." SET ".$sql." where ".$where);
		}

		//不同条件的数据更新，用法（数组文本条件）  arr[0] = "id=1" ； arr[1] = "id=2"
		function update_json_arr($biao,$json,$where_arr)
		{
			foreach ($json as $key => $value) {
			$sql = $sql.$key."='".$value."',";
			}
			$sql = substr($sql,0,strlen($sql)-1);

			for($i=0;$i<count($where_arr);$i++)
			{
				$where = $where . $where_arr[$i]." or";
			}
			$where = substr($where,0,strlen($where)-2);
			pdd_query("UPDATE ".$biao." SET ".$sql." where ".$where);
		}


		function delete($biao,$where)
		{
			pdd_query("DELETE FROM ".$biao." where ".$where);
		}

		function delete_arr($biao,$sql,$where_json)
		{
				//数组json。。。
			for ($i=0;$i<count($where_json);$i++)
			{
				foreach ($where_json[$i] as $key => $value) {
					$where = $where . $key."='".$value."' and";
				}
				$where = substr($where,0,strlen($where)-3)."or ";
			}
			$where = substr($where,0,strlen($where)-3);
			
			pdd_query("DELETE FROM ".$biao." where ".$sql." and ".$where);
		}

    		
	}


?>