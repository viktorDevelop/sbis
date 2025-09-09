<?php

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

$menu = array(
    array(
        'parent_menu' => 'global_menu_content',
        'sort' => 400,
        'text' => 'Обмен заказами сбис',
        'title' => 'Обмен заказами сбис',
        'url' => '#',
        'items_id' => 'menu_references',
        'items' => array(
            array(
                'text' => 'Настройки',
                'url' => 'webcanape_sbis_setting.php?lang=' . LANGUAGE_ID,

            ),

            array(
                'text' => 'Логи',
                'url' => 'webcanape_sbis_log_orders.php?lang=' . LANGUAGE_ID,
            ),

        ),
    ),


);

return $menu;