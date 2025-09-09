<?php

namespace Webcanape\Sbis;
use Bitrix\Main\Loader;
use Webcanape\Sbis\Log;
use Bitrix\Main\Context,
    Bitrix\Currency\CurrencyManager,
    Bitrix\Sale\Order,
    Bitrix\Sale\Basket,
    Bitrix\Sale\Delivery,
    Bitrix\Sale\PaySystem;

use \Webcanape\Sbis\BaseArrayHelper;
global $USER;

\Bitrix\Main\Loader::includeModule("sale");
\Bitrix\Main\Loader::includeModule("catalog");

class CreateOrderReserve {

    private static $instance;
    private  $reserveOrderField = [];

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            $c = __CLASS__;
            self::$instance = new $c;
        }
        return self::$instance;
    }

    public static function infoReserveOrder(&$event)
    {
        $instance = self::getInstance();
        $reservedFlag = 'N';
        $orderInfo = $event->toArray();
        $arBasketItems = $orderInfo['BASKET_ITEMS'];
        $arProperties = $orderInfo['PROPERTIES'];

//        Log::dump([
//            '$event'=>$event,
//            '$orderInfo'=>$orderInfo
//
//        ]);
        $arProdId = [];
        foreach ($arBasketItems as $item){
            $arProdId[] = $item['PRODUCT_ID'];
        }
        $arProducts = $instance->getProductAvalableCount($arProdId);
        $reserved = [];
        foreach ($arBasketItems as $basketProduct){
            foreach ($arProducts as $k=>$productItem){
                if ($basketProduct['PRODUCT_ID'] == $productItem['ID']){

                    if(intval($basketProduct['QUANTITY']) > intval($productItem['QUANTITY']) )
                    {
                        $reservedFlag = 'Y';
                        $reserved[] =[
                            'arBasketItems' => $arBasketItems,
                            'NEW_QUANTITY'=>abs($productItem['QUANTITY'] - $basketProduct['QUANTITY'])
                        ];
                        break;
                    }

                }
            }
        }

        $_SESSION['order_reserve'] = $reservedFlag;
        return true;
    }

    //получим массив товаров с доступным колличеством
    public function getProductAvalableCount($arProductId = []):array
    {
        if ($arProductId){
            $result = \Bitrix\Catalog\ProductTable::getList(array(
                'select'=>['ID','QUANTITY'],
                'filter' => array('=ID'=>$arProductId),
            ));
            if ($result){
                return  $result->fetchAll();
            }
        }
        return [];
    }


    public static function sendCreateOrder(&$event)
    {
        global $APPLICATION;
        $instance = self::getInstance();
      if( $_SESSION['order_reserve'] == 'Y'  && $APPLICATION->GetCurDir() !== '/bitrix/admin/')
      {
        $order = $event->getParameter('ENTITY');
        $arOrder = $order->toArray();
        $arProps = BaseArrayHelper::map($arOrder['PROPERTIES'],'CODE','VALUE');

        // получим корзину
        $o_basket = $order->getBasket();
        $arBasket = $o_basket->toArray();

        $reserved = [];
        $reserved['USER'] = $order->getUserId();
        $reserved['ORDER_ID'] = $order->getId();

        $reserved['PHONE'] = $arProps['PHONE'];

        $arProdId = [];
        foreach ($arBasket as $item){
            $arProdId[] = $item['PRODUCT_ID'];
        }
        $arProducts = $instance->getProductAvalableCount($arProdId);

        foreach ($arBasket as $basketProduct){
            foreach ($arProducts as $k=>$productItem){
                if ($basketProduct['PRODUCT_ID'] == $productItem['ID']){

                    if(intval($basketProduct['QUANTITY']) > intval($productItem['QUANTITY']) )
                    {
                        $reserved['PRODUCTS'][] =[
                            'arBasketItems' => $productItem['ID'],
                            'NEW_QUANTITY'=>abs($productItem['QUANTITY'] - $basketProduct['QUANTITY'])
                        ];
                    }
                }
            }
        }
        $host = $_SERVER['REQUEST_SCHEME'].'://'.$_SERVER['HTTP_HOST'].'/local/modules/webcanape.sbis/lib/OrderReserved.php';
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $host);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, ['orderData'=>json_encode($reserved)]);
        $out = curl_exec($curl);
        curl_close($curl);
        $_SESSION['order_reserve'] = 'N';
      }

//        Log::dump([
//            '$out'=>$out
//
//      ]);
        return true;
    }

    public  function createReserveOrder($orderData = [])
    {
        $basket = \Bitrix\Sale\Basket::create('s1');

        foreach ($orderData['PRODUCTS'] as $k=>$prod){
            $item = $basket->createItem('catalog', $prod['arBasketItems']);
            $item->setField('QUANTITY',$prod['NEW_QUANTITY']);
            $item->setField('CURRENCY', 'RUB');
            $item->setField('PRODUCT_PROVIDER_CLASS', '\Bitrix\Catalog\Product\CatalogProvider');
        }

        $basket->refresh();
        $order = \Bitrix\Sale\Order::create('s1', $orderData['USER'], 'RUB');
        $order->setPersonTypeId(1);
        $order->setBasket($basket);
        $ordrUrl = $_SERVER['REQUEST_SCHEME'].'://'.$_SERVER['HTTP_HOST'].'/bitrix/admin/sale_order_view.php?ID='.$orderData['ORDER_ID'];

        $commentText = 'предзаказ по заказу '.$orderData['ORDER_ID'];
        $commentText .= ' ссылка к заказу '.$ordrUrl;
        $commentText .= (!empty($orderData['PHONE'])) ?  ' номер телефона клиента '.$orderData['PHONE'] : '';
        $order->setField('COMMENTS',$commentText);

        $r = $order->save();

        $this->setPropertyOrderId($orderData['ORDER_ID'],$r->getId(),$orderData['PHONE']);
        if (!$r->isSuccess())
        {
            \Webcanape\Sbis\log::dump(['$order'=>$r->isSuccess()]);
        }else{
            \Webcanape\Sbis\log::dump(['$order'=>$r->isSuccess()]);
        }
    }

    // устанавливает свойство для основного заказа
    public function setPropertyOrderId($idOrder,$idOrderBase,$comment = '')
    {
        $order = \Bitrix\Sale\Order::load($idOrder);
        $props = $order->loadPropertyCollection()->toArray();
        $propertyCollection = $order->getPropertyCollection();
        $propId =  BaseArrayHelper::map($props,'CODE','ORDER_PROPS_ID');

        $undOrderProps = $propertyCollection->getItemByOrderPropertyId($propId['UNDORDER']);
        $undOrderProps->setValue($idOrderBase);
        $order->setField('COMMENTS',$comment);
        $order->save();
    }


}