<?php

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\EventManager;
use Webcanape\Sbis\SbisLogTable;
use Webcanape\Sbis\CreateOrderReserve;

Loc::loadMessages(__FILE__);

/**
 *   модуль создает 2 заказа.
 *  если у товара недостаточное колличество, один  актуальный которого хватает, второй предзаказ
 * 
 * https://cezon43.ru/
 * */

Loader::registerAutoLoadClasses("webcanape.sbis",
    [
        'Webcanape\Sbis\SbisLogTable' => 'classes/general/SbisLogTable.php',
        'Webcanape\Sbis\CreateOrderReserve' => 'lib/CreateOrderReserve.php',
        'Webcanape\Sbis\Log' => 'lib/Log.php',
        'Webcanape\Sbis\BaseArrayHelper' => 'lib/BaseArrayHelper.php'
    ]
);


class webcanape_sbis extends CModule
{
    public function __construct()
    {
        $arModuleVersion = array();

        include __DIR__ . '/version.php';

        if (is_array($arModuleVersion) && array_key_exists('VERSION', $arModuleVersion))
        {
            $this->MODULE_VERSION = $arModuleVersion['VERSION'];
            $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        }

        $this->MODULE_ID = str_replace("_", ".", get_class($this));
        $this->MODULE_NAME = 'Обмен заказами сбис';
        $this->MODULE_DESCRIPTION = 'Обмен заказами сбис';
        $this->MODULE_GROUP_RIGHTS = 'N';
        $this->PARTNER_NAME ='webcanape';
        $this->PARTNER_URI = '';
    }

    public function doInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->installFiles();
        $this->installDB();
        $this->registerEvents();
    }

    public function doUninstall()
    {
        $this->uninstallDB();
        $this->unInstallFiles();
        $this->unRegisterEvents();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    public function installFiles()
    {
        CopyDirFiles(__DIR__ . "/admin", $_SERVER["DOCUMENT_ROOT"] . "/bitrix/admin", true, true);

    }

    public function unInstallFiles()
    {
        DeleteDirFilesEx('/bitrix/admin/webcanape_sbis_log_orders.php');
        DeleteDirFilesEx('/bitrix/admin/webcanape_sbis_setting.php');
    }

    public function registerEvents()
    {
        $eventManager = EventManager::getInstance();
        //Вызывается после создания и расчета обьекта заказа.
        $eventManager->registerEventHandler("sale", "OnSaleComponentOrderCreated", $this->MODULE_ID, "webcanape\\sbis\\CreateOrderReserve", "infoReserveOrder");
        //Происходит в конце сохранения, когда заказ и все связанные сущности уже сохранены.
        $eventManager->registerEventHandler("sale", "OnSaleOrderSaved", $this->MODULE_ID, "webcanape\\sbis\\CreateOrderReserve", "sendCreateOrder");
    }

    public function unRegisterEvents()
    {
        $eventManager = EventManager::getInstance();
        $eventManager->unRegisterEventHandler("sale", "OnSaleComponentOrderCreated", $this->MODULE_ID, "webcanape\\sbis\\CreateOrderReserve", "infoReserveOrder");
        $eventManager->unRegisterEventHandler("sale", "OnSaleOrderSaved", $this->MODULE_ID, "webcanape\\sbis\\CreateOrderReserve", "sendCreateOrder");
    }

    public function installDB()
    {
        if (Loader::includeModule($this->MODULE_ID))
        {
            if (!SbisLogTable::getEntity()->getConnection()->isTableExists(SbisLogTable::getTableName())) {
                SbisLogTable::createTable();
            }

        }
    }

    public function uninstallDB()
    {
        if (Loader::includeModule($this->MODULE_ID))
        {
            $connection = Application::getInstance()->getConnection();
            $connection->dropTable(SbisLogTable::getTableName());
        }
    }
}