<?php defined('AuthCheck') or die('No direct access allowed.');
include('../application/config/config.php');
$chk = hash_hmac("sha256", KcFinder, Salt);
$auth = $_COOKIE['loginAuthenticated'];

if($chk === $auth){
	$ret = false;
}else{
	$ret = true;
}
