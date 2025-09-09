<?php
namespace Webcanape\Sbis;

use Bitrix\Main\Loader;

class Log {

    public static function dumpShow($ar, $die = false)
    {

    }

    public static function dump($ar)
    {
        $file = $_SERVER['DOCUMENT_ROOT'].'/local/modules/webcanape.sbis/log/succes.php';
        $ar['data'] = date('H:i:s d-m:Y');
        $datatoprintlog = print_r($ar,true);
        file_put_contents($file, $datatoprintlog .'\n', FILE_APPEND);
    }

}