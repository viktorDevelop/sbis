<?php

namespace Webcanape\Sbis;

use Bitrix\Main;
use Bitrix\Main\Entity;
use Bitrix\Main\Localization\Loc;

IncludeModuleLangFile(__FILE__);
class SbisLogTable extends Entity\DataManager
{
    static $module_id = "webcanape.sbis";

    public static function getFilePath()
    {
        return __FILE__;
    }

    public static function getTableName()
    {
        return 'webcanape_sbis_order_log';
    }

    public static function getMap()
    {
        return [
            new Entity\IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true,
            ]),

            new Entity\IntegerField('ORDER_ID', [
                'required' => true,
            ]),

            new Entity\DatetimeField('DATE_UPDATE', [
                'nullable' => true,
            ]),

            new Entity\BooleanField('SUCCESS', [
                'values' => ['N', 'Y'],
                'default_value' => 'N',
            ]),
        ];
    }

    public static function createTable()
    {
        static::getEntity()->createDbTable();
    }

    public static function dropTable()
    {
        static::getEntity()->getConnection()->dropTable(static::getTableName());
    }

}