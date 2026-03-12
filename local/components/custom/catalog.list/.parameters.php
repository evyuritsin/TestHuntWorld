<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

// Подключение языковых файлов
Loc::loadMessages(__FILE__);

/**
 * Функция возвращает массив параметров компонента
 * для настройки в административной части
 * 
 * @return array
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Получение списка инфоблоков каталога
 * 
 * @return array
 */
function getCatalogIblocks(): array
{
    $iblocks = ['' => Loc::getMessage('CATALOG_LIST_PARAM_SELECT')];
    
    if (!Loader::includeModule('iblock')) {
        return $iblocks;
    }
    
    $result = \Bitrix\Iblock\IblockTable::getList([
        'select' => ['ID', 'NAME'],
        'filter' => ['=IBLOCK_TYPE_ID' => 'catalog'],
        'order' => ['SORT' => 'ASC', 'NAME' => 'ASC']
    ]);
    
    while ($row = $result->fetch()) {
        $iblocks[$row['ID']] = $row['NAME'] . ' [' . $row['ID'] . ']';
    }
    
    return $iblocks;
}

/**
 * Получение списка валют
 * 
 * @return array
 */
function getCurrencies(): array
{
    $currencies = ['' => Loc::getMessage('CATALOG_LIST_PARAM_SELECT')];
    
    if (!Loader::includeModule('currency')) {
        return $currencies;
    }
    
    $result = \Bitrix\Currency\CurrencyTable::getList([
        'select' => ['CURRENCY', 'FULL_NAME'],
        'order' => ['SORT' => 'ASC']
    ]);
    
    while ($row = $result->fetch()) {
        $currencies[$row['CURRENCY']] = $row['FULL_NAME'] . ' (' . $row['CURRENCY'] . ')';
    }
    
    return $currencies;
}

/**
 * Получение типов цен
 * 
 * @return array
 */
function getPriceTypes(): array
{
    $types = ['' => Loc::getMessage('CATALOG_LIST_PARAM_SELECT')];
    
    if (!Loader::includeModule('catalog')) {
        return $types;
    }
    
    $result = \Bitrix\Catalog\GroupTable::getList([
        'select' => ['ID', 'NAME', 'BASE'],
        'order' => ['SORT' => 'ASC']
    ]);
    
    while ($row = $result->fetch()) {
        $baseMark = $row['BASE'] === 'Y' ? ' (' . Loc::getMessage('CATALOG_LIST_PARAM_BASE') . ')' : '';
        $types[$row['ID']] = $row['NAME'] . $baseMark;
    }
    
    return $types;
}

return [
    // Основные параметры
    'IBLOCK_ID' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_IBLOCK_ID'),
        'TYPE' => 'LIST',
        'VALUES' => getCatalogIblocks(),
        'DEFAULT' => '',
        'REFRESH' => 'Y'
    ],
    
    'PRICE_TYPE' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_PRICE_TYPE'),
        'TYPE' => 'LIST',
        'VALUES' => getPriceTypes(),
        'DEFAULT' => '',
        'REFRESH' => 'Y'
    ],
    
    // Настройки кеширования
    'CACHE_TYPE' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_CACHE_TYPE'),
        'TYPE' => 'LIST',
        'VALUES' => [
            'A' => Loc::getMessage('CATALOG_LIST_PARAM_CACHE_TYPE_AUTO'),
            'Y' => Loc::getMessage('CATALOG_LIST_PARAM_CACHE_TYPE_ALWAYS'),
            'N' => Loc::getMessage('CATALOG_LIST_PARAM_CACHE_TYPE_NEVER')
        ],
        'DEFAULT' => 'A'
    ],
    
    'CACHE_TIME' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_CACHE_TIME'),
        'TYPE' => 'STRING',
        'DEFAULT' => '3600'
    ],
    
    'CACHE_FILTER' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_CACHE_FILTER'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'N'
    ],
    
    // Настройки сортировки
    'SORT_BY' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_BY'),
        'TYPE' => 'LIST',
        'VALUES' => [
            'price' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_BY_PRICE'),
            'name' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_BY_NAME'),
            'id' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_BY_ID'),
            'date' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_BY_DATE'),
            'sort' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_BY_SORT'),
            'catalog_QUANTITY' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_BY_QUANTITY')
        ],
        'DEFAULT' => 'price'
    ],
    
    'SORT_ORDER' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_ORDER'),
        'TYPE' => 'LIST',
        'VALUES' => [
            'asc' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_ORDER_ASC'),
            'desc' => Loc::getMessage('CATALOG_LIST_PARAM_SORT_ORDER_DESC')
        ],
        'DEFAULT' => 'asc'
    ],
    
    // Настройки вывода
    'PAGE_ELEMENT_COUNT' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_PAGE_ELEMENT_COUNT'),
        'TYPE' => 'STRING',
        'DEFAULT' => '20'
    ],
    
    'LINE_ELEMENT_COUNT' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_LINE_ELEMENT_COUNT'),
        'TYPE' => 'STRING',
        'DEFAULT' => '3'
    ],
    
    // Настройки отображения
    'SHOW_ALL_WO_SECTION' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_SHOW_ALL_WO_SECTION'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'N'
    ],
    
    'HIDE_NOT_AVAILABLE' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_HIDE_NOT_AVAILABLE'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'N'
    ],
    
    'HIDE_NOT_AVAILABLE_OFFERS' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_HIDE_NOT_AVAILABLE_OFFERS'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'N'
    ],
    
    // Настройки валюты
    'CONVERT_CURRENCY' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_CONVERT_CURRENCY'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'N',
        'REFRESH' => 'Y'
    ],
    
    'CURRENCY_ID' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_CURRENCY_ID'),
        'TYPE' => 'LIST',
        'VALUES' => getCurrencies(),
        'DEFAULT' => 'RUB'
    ],
    
    // Настройки заголовков и мета-тегов
    'SET_TITLE' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_SET_TITLE'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'Y'
    ],
    
    'ADD_SECTIONS_CHAIN' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_ADD_SECTIONS_CHAIN'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'N'
    ],
    
    'SET_BROWSER_TITLE' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_SET_BROWSER_TITLE'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'N'
    ],
    
    'SET_META_KEYWORDS' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_SET_META_KEYWORDS'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'N'
    ],
    
    'SET_META_DESCRIPTION' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_SET_META_DESCRIPTION'),
        'TYPE' => 'CHECKBOX',
        'DEFAULT' => 'N'
    ],
    
    // Настройки ссылок
    'DETAIL_URL' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_DETAIL_URL'),
        'TYPE' => 'STRING',
        'DEFAULT' => 'catalog/detail/#ELEMENT_CODE#/'
    ],
    
    // Настройки изображений
    'PICTURE_WIDTH' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_PICTURE_WIDTH'),
        'TYPE' => 'STRING',
        'DEFAULT' => '200'
    ],
    
    'PICTURE_HEIGHT' => [
        'NAME' => Loc::getMessage('CATALOG_LIST_PARAM_PICTURE_HEIGHT'),
        'TYPE' => 'STRING',
        'DEFAULT' => '200'
    ]
];