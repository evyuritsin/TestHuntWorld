<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

// Проверка подключения модулей
if (!Loader::includeModule('iblock')) {
    ShowError(Loc::getMessage('CATALOG_LIST_MODULE_IBLOCK_ERROR'));
    return;
}

if (!Loader::includeModule('catalog')) {
    ShowError(Loc::getMessage('CATALOG_LIST_MODULE_CATALOG_ERROR'));
    return;
}

// Подключение языковых файлов
Loc::loadMessages(__FILE__);

// Значения по умолчанию
$arDefaultParams = [
    'IBLOCK_ID' => 0,
    'CACHE_TIME' => 3600,
    'CACHE_TYPE' => 'A',
    'SORT_BY' => 'price',
    'SORT_ORDER' => 'asc',
    'PAGE_ELEMENT_COUNT' => 20,
    'SHOW_ALL_WO_SECTION' => 'N',
    'SET_TITLE' => 'Y',
    'ADD_SECTIONS_CHAIN' => 'N',
    'SET_BROWSER_TITLE' => 'N',
    'SET_META_KEYWORDS' => 'N',
    'SET_META_DESCRIPTION' => 'N',
    'CACHE_FILTER' => 'N',
    'CONVERT_CURRENCY' => 'N',
    'CURRENCY_ID' => 'RUB'
];

// Применение значений по умолчанию
$arParams = array_merge($arDefaultParams, $arParams);

// Очистка параметров
$arParams['IBLOCK_ID'] = intval($arParams['IBLOCK_ID']);
$arParams['CACHE_TIME'] = intval($arParams['CACHE_TIME']);
if ($arParams['CACHE_TIME'] <= 0) {
    $arParams['CACHE_TIME'] = 3600;
}
$arParams['PAGE_ELEMENT_COUNT'] = intval($arParams['PAGE_ELEMENT_COUNT']);
if ($arParams['PAGE_ELEMENT_COUNT'] <= 0) {
    $arParams['PAGE_ELEMENT_COUNT'] = 20;
}

// Валидация параметров сортировки
$allowedSortFields = ['price', 'name', 'id', 'date', 'sort', 'catalog_QUANTITY'];
$sortBy = strtolower($arParams['SORT_BY']);
if (!in_array($sortBy, $allowedSortFields, true)) {
    $sortBy = 'price';
}
$sortOrder = strtoupper($arParams['SORT_ORDER']) === 'DESC' ? 'desc' : 'asc';

// Обработка параметров кеширования
$cacheId = [
    $arParams['IBLOCK_ID'],
    $sortBy,
    $sortOrder,
    $arParams['PAGE_ELEMENT_COUNT'],
    $USER->GetUserGroupArray()
];

// Создание объекта кеша
$cache = \Bitrix\Main\Data\Cache::createInstance();

// Проверка необходимости кеширования
if ($arParams['CACHE_TYPE'] === 'N' || $arParams['CACHE_TYPE'] === 'A' && $_SESSION['SESS_ADMIN'] !== 'Y') {
    $cache->setCacheLibrary(false);
}

// Параметры кеширования
$cachePath = '/custom/catalog.list/' . $arParams['IBLOCK_ID'];
$cacheKey = md5(serialize($cacheId));

// Проверка закэшированных данных
if ($cache->initCache($arParams['CACHE_TIME'], $cacheKey, $cachePath)) {
    $arResult = $cache->getVars();
} elseif ($cache->startDataCache()) {
    // Подключение класса компонента
    if (!class_exists('\Custom\CatalogList\CatalogList')) {
        require_once __DIR__ . '/class.php';
    }
    
    try {
        // Проверка существования инфоблока
        if (!\Custom\CatalogList\CatalogList::isIblockExists($arParams['IBLOCK_ID'])) {
            throw new \Exception(Loc::getMessage('CATALOG_LIST_IBLOCK_NOT_FOUND'));
        }
        
        // Создание экземпляра класса
        $catalog = new \Custom\CatalogList\CatalogList(
            $arParams['IBLOCK_ID'],
            $arParams['CACHE_TIME']
        );
        
        // Установка сортировки
        $catalog->setSorting($sortBy, $sortOrder);
        
        // Получение списка товаров
        $items = $catalog->getItems();
        
        // Ограничение количества элементов для постраничной навигации
        $arResult['ITEMS'] = array_slice($items, 0, $arParams['PAGE_ELEMENT_COUNT']);
        $arResult['TOTAL_COUNT'] = count($items);
        $arResult['SHOWED_COUNT'] = count($arResult['ITEMS']);
        
        // Информация о сортировке
        $arResult['SORT'] = [
            'BY' => $sortBy,
            'ORDER' => $sortOrder
        ];
        
        // Мета-теги
        $arResult['META'] = [
            'TITLE' => Loc::getMessage('CATALOG_LIST_DEFAULT_TITLE'),
            'BROWSER_TITLE' => '',
            'KEYWORDS' => '',
            'DESCRIPTION' => ''
        ];
        
        // Сохранение в кеш
        $cache->endDataCache($arResult);
        
    } catch (\Exception $e) {
        $cache->abortDataCache();
        ShowError($e->getMessage());
        return;
    }
} else {
    // Кеширование уже выполняется другим процессом
    return;
}

// Установка заголовков страницы
if ($arParams['SET_TITLE'] === 'Y') {
    $APPLICATION->SetTitle($arResult['META']['TITLE']);
}

if ($arParams['SET_BROWSER_TITLE'] === 'Y' && !empty($arResult['META']['BROWSER_TITLE'])) {
    $APPLICATION->SetPageProperty('title', $arResult['META']['BROWSER_TITLE']);
}

if ($arParams['SET_META_KEYWORDS'] === 'Y' && !empty($arResult['META']['KEYWORDS'])) {
    $APPLICATION->SetPageProperty('keywords', $arResult['META']['KEYWORDS']);
}

if ($arParams['SET_META_DESCRIPTION'] === 'Y' && !empty($arResult['META']['DESCRIPTION'])) {
    $APPLICATION->SetPageProperty('description', $arResult['META']['DESCRIPTION']);
}

// Передача данных в шаблон
$this->includeComponentTemplate();