<?php

namespace Custom\CatalogList;

use Bitrix\Main;
use Bitrix\Main\Data\Cache;
use Bitrix\Iblock\Elements\ElementCatalogTable;
use Bitrix\Catalog\ProductTable;
use Bitrix\Catalog\PriceTable;
use Bitrix\Iblock\IblockTable;

/**
 * Класс для работы с каталогом товаров
 * Использует D7 ORM для работы с данными
 */
class CatalogList
{
    /** @var int ID инфоблока */
    private int $iblockId;

    /** @var string Путь для кеширования */
    private string $cachePath;

    /** @var int Время жизни кеша в секундах */
    private int $cacheTime;

    /** @var array Настройки сортировки */
    private array $sorting = [
        'by' => 'price',
        'order' => 'asc'
    ];

    /**
     * Конструктор класса
     *
     * @param int $iblockId ID инфоблока каталога
     * @param int $cacheTime Время кеширования (по умолчанию 1 час)
     */
    public function __construct(int $iblockId, int $cacheTime = 3600)
    {
        $this->iblockId = $iblockId;
        $this->cacheTime = $cacheTime;
        $this->cachePath = '/custom/catalog.list/' . $iblockId;
    }

    /**
     * Установка параметров сортировки
     *
     * @param string $sortBy Поле для сортировки (price, name, id, date)
     * @param string $sortOrder Направление сортировки (asc, desc)
     * @return self
     */
    public function setSorting(string $sortBy, string $sortOrder = 'asc'): self
    {
        $allowedSortFields = ['price', 'name', 'id', 'date', 'sort'];
        
        if (!in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'price';
        }
        
        $sortOrder = strtolower($sortOrder) === 'desc' ? 'desc' : 'asc';
        
        $this->sorting = [
            'by' => $sortBy,
            'order' => $sortOrder
        ];
        
        return $this;
    }

    /**
     * Получение списка товаров с кешированием
     *
     * @return array Массив товаров
     */
    public function getItems(): array
    {
        $cache = Cache::createInstance();
        $cacheId = md5(serialize($this->sorting) . '_' . $this->iblockId);
        
        // Пытаемся получить данные из кеша
        if ($cache->initCache($this->cacheTime, $cacheId, $this->cachePath)) {
            $cachedData = $cache->getVars();
            if (is_array($cachedData)) {
                return $cachedData;
            }
        }
        
        // Кеш отсутствует или устарел - получаем данные из БД
        if ($cache->startDataCache()) {
            $items = $this->loadItems();
            
            // Сохраняем в кеш
            $cache->endDataCache($items);
        }
        
        return $items ?? [];
    }

    /**
     * Загрузка товаров из базы данных через D7
     *
     * @return array Массив товаров
     */
    private function loadItems(): array
    {
        $items = [];
        
        // Получаем ID типа цены (базовая цена)
        $priceTypeId = $this->getPriceTypeId();
        
        // Формируем запрос к БД
        $query = new Main\Entity\Query(ElementCatalogTable::class);
        
        $query->setSelect([
            'ID',
            'NAME',
            'PREVIEW_TEXT',
            'PREVIEW_PICTURE',
            'DETAIL_PICTURE',
            'CODE',
            'IBLOCK_ID',
            'ACTIVE_FROM',
            'SORT',
            'PRICE' => 'PRICES.PRICE',
            'CURRENCY' => 'PRICES.CURRENCY',
            'CATALOG_QUANTITY' => 'PRODUCT.QUANTITY',
            'MEASURE' => 'PRODUCT.MEASURE'
        ]);
        
        // Фильтр по инфоблоку и активности
        $query->setFilter([
            '=IBLOCK_ID' => $this->iblockId,
            '=ACTIVE' => 'Y'
        ]);
        
        // Установка сортировки
        $order = $this->getSortOrder();
        $query->setOrder($order);
        
        // Ограничение количества
        $query->setLimit(100);
        
        // Количество товаров для отображения
        $query->setOffset(0);
        
        // Выполняем запрос
        $result = $query->exec();
        
        while ($row = $result->fetch()) {
            $items[] = $this->prepareItem($row);
        }
        
        return $items;
    }

    /**
     * Подготовка данных товара для вывода
     *
     * @param array $row Данные из БД
     * @return array Подготовленный массив товара
     */
    private function prepareItem(array $row): array
    {
        // Обработка изображения
        $picture = null;
        if (!empty($row['PREVIEW_PICTURE'])) {
            $picture = $this->getImagePath($row['PREVIEW_PICTURE']);
        } elseif (!empty($row['DETAIL_PICTURE'])) {
            $picture = $this->getImagePath($row['DETAIL_PICTURE']);
        }
        
        // Форматирование цены
        $price = !empty($row['PRICE']) ? floatval($row['PRICE']) : 0;
        $currency = !empty($row['CURRENCY']) ? $row['CURRENCY'] : 'RUB';
        
        // Форматирование остатка
        $quantity = isset($row['CATALOG_QUANTITY']) ? intval($row['CATALOG_QUANTITY']) : 0;
        $isAvailable = $quantity > 0;
        
        return [
            'ID' => intval($row['ID']),
            'NAME' => html_entity_decode($row['NAME']),
            'CODE' => $row['CODE'],
            'PREVIEW_TEXT' => $row['PREVIEW_TEXT'],
            'PREVIEW_PICTURE' => $picture,
            'DETAIL_PICTURE' => !empty($row['DETAIL_PICTURE']) 
                ? $this->getImagePath($row['DETAIL_PICTURE']) 
                : null,
            'PRICE' => $price,
            'FORMATTED_PRICE' => $this->formatPrice($price, $currency),
            'CURRENCY' => $currency,
            'QUANTITY' => $quantity,
            'IS_AVAILABLE' => $isAvailable,
            'MEASURE' => !empty($row['MEASURE']) ? $row['MEASURE'] : 'шт',
            'ACTIVE_FROM' => !empty($row['ACTIVE_FROM']) 
                ? new Main\Type\DateTime($row['ACTIVE_FROM']) 
                : null,
            'SORT' => intval($row['SORT']),
            'DETAIL_URL' => $this->getDetailUrl($row['ID'], $row['CODE'])
        ];
    }

    /**
     * Получение ID базового типа цены
     *
     * @return int|null
     */
    private function getPriceTypeId(): ?int
    {
        $priceType = \Bitrix\Catalog\GroupTable::getList([
            'select' => ['ID'],
            'filter' => ['=BASE' => 'Y'],
            'limit' => 1
        ])->fetch();
        
        return $priceType ? intval($priceType['ID']) : null;
    }

    /**
     * Получение массива сортировки для запроса
     *
     * @return array
     */
    private function getSortOrder(): array
    {
        $sortMap = [
            'price' => ['PRICES.PRICE' => $this->sorting['order']],
            'name' => ['NAME' => $this->sorting['order']],
            'id' => ['ID' => $this->sorting['order']],
            'date' => ['ACTIVE_FROM' => $this->sorting['order']],
            'sort' => ['SORT' => $this->sorting['order']]
        ];
        
        return $sortMap[$this->sorting['by']] ?? ['NAME' => 'ASC'];
    }

    /**
     * Получение пути к изображению
     *
     * @param int $imageId ID изображения
     * @return string|null
     */
    private function getImagePath(int $imageId): ?string
    {
        $image = \CFile::GetFileArray($imageId);
        if ($image && $image['SRC']) {
            return $image['SRC'];
        }
        return null;
    }

    /**
     * Форматирование цены для вывода
     *
     * @param float $price Цена
     * @param string $currency Валюта
     * @return string
     */
    private function formatPrice(float $price, string $currency): string
    {
        return \CCurrencyLang::FormatCurrency($price, $currency);
    }

    /**
     * Получение URL детальной страницы товара
     *
     * @param int $id ID товара
     * @param string $code Символьный код
     * @return string
     */
    private function getDetailUrl(int $id, string $code): string
    {
        return '/catalog/detail/' . ($code ?: $id) . '/';
    }

    /**
     * Очистка кеша компонента
     *
     * @return bool
     */
    public function clearCache(): bool
    {
        $cache = Cache::createInstance();
        return $cache->clean($this->cachePath);
    }

    /**
     * Проверка существования инфоблока
     *
     * @param int $iblockId ID инфоблока
     * @return bool
     */
    public static function isIblockExists(int $iblockId): bool
    {
        $iblock = IblockTable::getById($iblockId)->fetch();
        return !empty($iblock);
    }

    /**
     * Получение списка доступных инфоблоков каталога
     *
     * @return array
     */
    public static function getCatalogIblocks(): array
    {
        $iblocks = [];
        
        $result = IblockTable::getList([
            'select' => ['ID', 'NAME', 'CODE'],
            'filter' => ['=IBLOCK_TYPE_ID' => 'catalog'],
            'order' => ['SORT' => 'ASC', 'NAME' => 'ASC']
        ]);
        
        while ($row = $result->fetch()) {
            $iblocks[] = [
                'ID' => intval($row['ID']),
                'NAME' => $row['NAME'],
                'CODE' => $row['CODE']
            ];
        }
        
        return $iblocks;
    }
}