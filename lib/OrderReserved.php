<?php
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');
//require_once $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_before.php';


\Bitrix\Main\Loader::includeModule('webcanape.sbis');
//\Webcanape\Sbis\log::dump($_POST);

if (isset($_POST['orderData']))
{
    $orderData = json_decode($_POST['orderData'],true);
//    \Webcanape\Sbis\log::dump(['$order'=>$orderData]);
    \Webcanape\Sbis\CreateOrderReserve::getInstance()->createReserveOrder($orderData);
}

die();

//echo "<pre>";var_dump($_POST); die();