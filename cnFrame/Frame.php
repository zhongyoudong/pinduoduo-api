<?php
require("plugin/config.php");//加载数据库处理插件
require("plugin/nl.php");//加载数据库处理插件
require("plugin/sql.php");//加载数据库处理插件
require("plugin/json.php");//加载数据库处理插件
require("plugin/log.php");//加载数据库处理插件
require("plugin/safe.php");//加载安全加密通讯插件
require("plugin/http.php");//加载安全加密通讯插件


$cnSql = new sql();
$cnJson = new json();
$cnLog = new log();
$cnNl = new nl();
$cnSafe = new safe();
?>