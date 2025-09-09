<?php

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_admin_before.php");
$path = \Bitrix\Main\Loader::getLocal('modules/webcanape.sbis/admin/webcanape_sbis_log_orders.php');
if (file_exists($path)) {
    include $path;
} else {
    ShowMessage('webcanape_sbis_log_orders.php not found!');
}
