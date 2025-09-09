<?php
global $DBType;

use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses(
    "webcanape.sbis",
    [

        'Webcanape\Sbis\SbisLogTable' => 'classes/general/SbisLogTable.php',
        'Webcanape\Sbis\CreateOrderReserve' => 'lib/CreateOrderReserve.php',
        'Webcanape\Sbis\Log' => 'lib/Log.php',
        'Webcanape\Sbis\BaseArrayHelper' => 'lib/BaseArrayHelper.php',

    ]
);