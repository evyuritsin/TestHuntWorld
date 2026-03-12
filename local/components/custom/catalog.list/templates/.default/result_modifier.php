<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

// Подключение языковых файлов
Loc::loadMessages(__FILE__);

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Модификация результата перед выводом шаблона
 * 
 * @param array $arResult Результат работы компонента
 * @param array $arParams Параметры компонента
 */

if (!is_array($arResult['ITEMS']) || empty($arResult['ITEMS'])) {
    return;
}

// Подключение модулей
if (!Loader::includeModule('iblock')) {
    return;
}

if (!Loader::includeModule('catalog')) {
    return;
}

if (!Loader::includeModule('currency')) {
    return;
}

// Обработка каждого товара
foreach ($arResult['ITEMS'] as &$item) {
    // Обработка изображений
    if (!empty($item['PREVIEW_PICTURE'])) {
        $item['PREVIEW_PICTURE_RESIZED'] = CFile::ResizeImageGet(
            $item['PREVIEW_PICTURE'],
            [
                'width' => !empty($arParams['PICTURE_WIDTH']) ? intval($arParams['PICTURE_WIDTH']) : 300,
                'height' => !empty($arParams['PICTURE_HEIGHT']) ? intval($arParams['PICTURE_HEIGHT']) : 300
            ],
            BX_RESIZE_IMAGE_PROPORTIONAL,
            true
        );
    }
    
    if (!empty($item['DETAIL_PICTURE'])) {
        $item['DETAIL_PICTURE_RESIZED'] = CFile::ResizeImageGet(
            $item['DETAIL_PICTURE'],
            [
                'width' => !empty($arParams['PICTURE_WIDTH']) ? intval($arParams['PICTURE_WIDTH']) : 800,
                'height' => !empty($arParams['PICTURE_HEIGHT']) ? intval($arParams['PICTURE_HEIGHT']) : 800
            ],
            BX_RESIZE_IMAGE_PROPORTIONAL,
            true
        );
    }
    
    // Обработка цены с конвертацией валюты
    if ($arParams['CONVERT_CURRENCY'] === 'Y' && !empty($arParams['CURRENCY_ID'])) {
        if ($item['CURRENCY'] !== $arParams['CURRENCY_ID']) {
            $item['PRICE_CONVERTED'] = CCurrencyRates::ConvertCurrency(
                $item['PRICE'],
                $item['CURRENCY'],
                $arParams['CURRENCY_ID']
            );
            $item['FORMATTED_PRICE_CONVERTED'] = CCurrencyLang::FormatCurrency(
                $item['PRICE_CONVERTED'],
                $arParams['CURRENCY_ID']
            );
            $item['CURRENCY_CONVERTED'] = $arParams['CURRENCY_ID'];
        }
    }
    
    // Формирование ссылки на детальную страницу
    if (!empty($arParams['DETAIL_URL'])) {
        $item['DETAIL_URL'] = str_replace(
            ['#ELEMENT_ID#', '#ELEMENT_CODE#'],
            [$item['ID'], $item['CODE']],
            $arParams['DETAIL_URL']
        );
    }
    
    // Добавление флага "только для зарегистрированных"
    if ($item['PRICE'] <= 0) {
        $item['SHOW_PRICE'] = false;
        $item['PRICE_HIDE'] = true;
    } else {
        $item['SHOW_PRICE'] = true;
        $item['PRICE_HIDE'] = false;
    }
    
    // Проверка доступности товара для покупки
    $item['CAN_BUY'] = $item['IS_AVAILABLE'] && $item['SHOW_PRICE'];
    
    // Получение информации о скидке
    if ($item['CAN_BUY']) {
        $item['DISCOUNT'] = false;
        
        // Здесь можно добавить логику получения скидки
        // Например, через модуль Торговые предложения
    }
    
    // Обработка текстов
    if (!empty($item['PREVIEW_TEXT'])) {
        // Удаление HTML тегов если нужно
        if ($arParams['PREVIEW_TEXT_USE_HTML'] !== 'Y') {
            $item['PREVIEW_TEXT'] = strip_tags($item['PREVIEW_TEXT']);
        }
    }
    
    // Добавление свойств для JS
    $item['JS_PARAMS'] = [
        'ID' => $item['ID'],
        'NAME' => $item['NAME'],
        'PRICE' => $item['PRICE'],
        'CURRENCY' => $item['CURRENCY'],
        'CAN_BUY' => $item['CAN_BUY'],
        'DETAIL_URL' => $item['DETAIL_URL']
    ];
}

unset($item);

// Сортировка результатов (дублирование логики на случай если кеш был очищен)
$sortFields = [
    'price' => 'PRICE',
    'name' => 'NAME',
    'id' => 'ID',
    'date' => 'ACTIVE_FROM',
    'sort' => 'SORT'
];

$sortBy = strtoupper($arParams['SORT_BY'] ?? 'price');
$sortOrder = strtoupper($arParams['SORT_ORDER'] ?? 'asc') === 'DESC' ? 'SORT_DESC' : 'SORT_ASC';

if (isset($sortFields[$sortBy])) {
    $sortColumn = $sortFields[$sortBy];
    
    usort($arResult['ITEMS'], function($a, $b) use ($sortColumn, $sortOrder) {
        $valA = $a[$sortColumn] ?? '';
        $valB = $b[$sortColumn] ?? '';
        
        // Для числовых значений
        if (is_numeric($valA) && is_numeric($valB)) {
            return $sortOrder === 'SORT_DESC' 
                ? ($valB - $valA) 
                : ($valA - $valB);
        }
        
        // Для строковых значений
        $result = strcmp($valA, $valB);
        return $sortOrder === 'SORT_DESC' ? -$result : $result;
    });
}

// Ограничение количества элементов для постраничной навигации
if (!empty($arParams['PAGE_ELEMENT_COUNT'])) {
    $arResult['ITEMS'] = array_slice(
        $arResult['ITEMS'], 
        0, 
        intval($arParams['PAGE_ELEMENT_COUNT'])
    );
}

// Добавление мета-информации для заголовков
if (empty($arResult['META']['TITLE'])) {
    $arResult['META']['TITLE'] = Loc::getMessage('CATALOG_LIST_DEFAULT_TITLE');
}

// Добавление информации о доступных сортировках для UI
$arResult['AVAILABLE_SORT'] = [
    [
        'CODE' => 'price',
        'NAME' => Loc::getMessage('CATALOG_LIST_SORT_PRICE'),
        'ASC' => 'price_asc',
        'DESC' => 'price_desc'
    ],
    [
        'CODE' => 'name',
        'NAME' => Loc::getMessage('CATALOG_LIST_SORT_NAME'),
        'ASC' => 'name_asc',
        'DESC' => 'name_desc'
    ],
    [
        'CODE' => 'date',
        'NAME' => Loc::getMessage('CATALOG_LIST_SORT_DATE'),
        'ASC' => 'date_asc',
        'DESC' => 'date_desc'
    ]
];