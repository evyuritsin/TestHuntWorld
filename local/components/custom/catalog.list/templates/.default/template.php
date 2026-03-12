<?php

use Bitrix\Main\Localization\Loc;

// Подключение языковых файлов
Loc::loadMessages(__FILE__);

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * @var array $arResult
 * @var array $arParams
 * @var CMain $APPLICATION
 * @var CBitrixComponent $this
 */

// Проверка наличия товаров
if (!is_array($arResult['ITEMS']) || empty($arResult['ITEMS'])) {
    echo '<div class="catalog-list-empty">' . Loc::getMessage('CATALOG_LIST_NO_ITEMS') . '</div>';
    return;
}

// CSS классы
$containerClass = !empty($arParams['CONTAINER_CLASS']) ? $arParams['CONTAINER_CLASS'] : 'catalog-list';
$itemClass = !empty($arParams['ITEM_CLASS']) ? $arParams['ITEM_CLASS'] : 'catalog-list-item';
?>

<div class="<?= $containerClass ?>">
    <!-- Панель управления -->
    <div class="catalog-list-controls">
        <!-- Сортировка -->
        <div class="catalog-list-sort">
            <span class="catalog-list-sort-label"><?= Loc::getMessage('CATALOG_LIST_SORT_LABEL') ?>:</span>
            <select class="catalog-list-sort-select" onchange="applySort(this.value)">
                <option value="price_asc" <?= ($arResult['SORT']['BY'] === 'price' && $arResult['SORT']['ORDER'] === 'asc') ? 'selected' : '' ?>>
                    <?= Loc::getMessage('CATALOG_LIST_SORT_PRICE_ASC') ?>
                </option>
                <option value="price_desc" <?= ($arResult['SORT']['BY'] === 'price' && $arResult['SORT']['ORDER'] === 'desc') ? 'selected' : '' ?>>
                    <?= Loc::getMessage('CATALOG_LIST_SORT_PRICE_DESC') ?>
                </option>
                <option value="name_asc" <?= ($arResult['SORT']['BY'] === 'name' && $arResult['SORT']['ORDER'] === 'asc') ? 'selected' : '' ?>>
                    <?= Loc::getMessage('CATALOG_LIST_SORT_NAME_ASC') ?>
                </option>
                <option value="name_desc" <?= ($arResult['SORT']['BY'] === 'name' && $arResult['SORT']['ORDER'] === 'desc') ? 'selected' : '' ?>>
                    <?= Loc::getMessage('CATALOG_LIST_SORT_NAME_DESC') ?>
                </option>
                <option value="date_desc" <?= ($arResult['SORT']['BY'] === 'date' && $arResult['SORT']['ORDER'] === 'desc') ? 'selected' : '' ?>>
                    <?= Loc::getMessage('CATALOG_LIST_SORT_DATE_DESC') ?>
                </option>
            </select>
        </div>
        
        <!-- Количество товаров -->
        <div class="catalog-list-count">
            <?= Loc::getMessage('CATALOG_LIST_SHOWED') ?>: <?= $arResult['SHOWED_COUNT'] ?> / <?= $arResult['TOTAL_COUNT'] ?>
        </div>
    </div>

    <!-- Список товаров -->
    <div class="catalog-list-items">
        <?php foreach ($arResult['ITEMS'] as $arItem): ?>
            <div class="<?= $itemClass ?>" data-id="<?= $arItem['ID'] ?>">
                <!-- Изображение -->
                <div class="catalog-list-item-image">
                    <?php if ($arItem['PREVIEW_PICTURE']): ?>
                        <a href="<?= $arItem['DETAIL_URL'] ?>">
                            <img 
                                src="<?= $arItem['PREVIEW_PICTURE'] ?>" 
                                alt="<?= htmlspecialcharsbx($arItem['NAME']) ?>"
                                <?php if (!empty($arParams['PICTURE_WIDTH'])): ?>
                                    width="<?= intval($arParams['PICTURE_WIDTH']) ?>"
                                <?php endif; ?>
                                <?php if (!empty($arParams['PICTURE_HEIGHT'])): ?>
                                    height="<?= intval($arParams['PICTURE_HEIGHT']) ?>"
                                <?php endif; ?>
                            />
                        </a>
                    <?php else: ?>
                        <div class="catalog-list-item-no-image">
                            <span><?= Loc::getMessage('CATALOG_LIST_NO_IMAGE') ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Бейдж "Нет в наличии" -->
                    <?php if (!$arItem['IS_AVAILABLE']): ?>
                        <div class="catalog-list-item-badge catalog-list-item-badge-out">
                            <?= Loc::getMessage('CATALOG_LIST_NOT_AVAILABLE') ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Информация о товаре -->
                <div class="catalog-list-item-content">
                    <!-- Название -->
                    <div class="catalog-list-item-name">
                        <a href="<?= $arItem['DETAIL_URL'] ?>">
                            <?= htmlspecialcharsbx($arItem['NAME']) ?>
                        </a>
                    </div>

                    <!-- Артикул (если есть) -->
                    <?php if (!empty($arItem['CODE'])): ?>
                        <div class="catalog-list-item-code">
                            <?= Loc::getMessage('CATALOG_LIST_ARTICLE') ?>: <?= htmlspecialcharsbx($arItem['CODE']) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Описание -->
                    <?php if (!empty($arItem['PREVIEW_TEXT'])): ?>
                        <div class="catalog-list-item-preview">
                            <?= TruncateText(strip_tags($arItem['PREVIEW_TEXT']), 100) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Остаток -->
                    <div class="catalog-list-item-quantity <?= $arItem['IS_AVAILABLE'] ? 'in-stock' : 'out-of-stock' ?>">
                        <?php if ($arItem['IS_AVAILABLE']): ?>
                            <span class="stock-indicator stock-indicator-in"></span>
                            <span><?= Loc::getMessage('CATALOG_LIST_IN_STOCK') ?>: <?= $arItem['QUANTITY'] ?> <?= htmlspecialcharsbx($arItem['MEASURE']) ?></span>
                        <?php else: ?>
                            <span class="stock-indicator stock-indicator-out"></span>
                            <span><?= Loc::getMessage('CATALOG_LIST_OUT_OF_STOCK') ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Цена -->
                    <div class="catalog-list-item-price">
                        <?php if ($arItem['PRICE'] > 0): ?>
                            <span class="price-value"><?= $arItem['FORMATTED_PRICE'] ?></span>
                        <?php else: ?>
                            <span class="price-value price-on-request"><?= Loc::getMessage('CATALOG_LIST_PRICE_ON_REQUEST') ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Кнопка "В корзину" -->
                    <div class="catalog-list-item-actions">
                        <?php if ($arItem['IS_AVAILABLE']): ?>
                            <button 
                                type="button" 
                                class="btn btn-primary catalog-list-btn-buy"
                                data-id="<?= $arItem['ID'] ?>"
                                onclick="addToCart(<?= $arItem['ID'] ?>)"
                            >
                                <?= Loc::getMessage('CATALOG_LIST_BUY') ?>
                            </button>
                        <?php else: ?>
                            <button 
                                type="button" 
                                class="btn btn-secondary catalog-list-btn-notify"
                                data-id="<?= $arItem['ID'] ?>"
                            >
                                <?= Loc::getMessage('CATALOG_LIST_NOTIFY_WHEN_AVAILABLE') ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Постраничная навигация (если нужна) -->
    <?php if ($arResult['TOTAL_COUNT'] > $arResult['SHOWED_COUNT']): ?>
        <div class="catalog-list-pagination">
            <?php
            // Здесь можно подключить постраничную навигацию
            // $APPLICATION->IncludeComponent("bitrix:system.pagenavigation", ...)
            ?>
        </div>
    <?php endif; ?>
</div>

<script>
/**
 * Функция сортировки
 * @param {string} value - значение в формате " поле_направление"
 */
function applySort(value) {
    var params = value.split('_');
    var sortBy = params[0];
    var sortOrder = params[1];
    
    // Перезагрузка страницы с новыми параметрами сортировки
    var currentUrl = window.location.href;
    var url = new URL(currentUrl);
    
    url.searchParams.set('sort_by', sortBy);
    url.searchParams.set('sort_order', sortOrder);
    
    window.location.href = url.toString();
}

/**
 * Функция добавления в корзину
 * @param {number} id - ID товара
 */
function addToCart(id) {
    // Пример реализации - нужно адаптировать под конкретный проект
    console.log('Add to cart:', id);
    
    BX.ajax.runComponentAction('custom:catalog.list', 'addToCart', {
        mode: 'class',
        data: {
            id: id
        }
    }).then(function(response) {
        if (response.data && response.data.success) {
            // Обновление количества в корзине
            updateCartCounter(response.data.count);
            
            // Показ уведомления
            showNotification('<?= Loc::getMessage('CATALOG_LIST_ADDED_TO_CART') ?>');
        }
    }).catch(function(error) {
        console.error('Error adding to cart:', error);
    });
}

/**
 * Обновление счетчика корзины
 * @param {number} count - количество товаров
 */
function updateCartCounter(count) {
    var counter = document.querySelector('.header-cart-count');
    if (counter) {
        counter.textContent = count;
    }
}

/**
 * Показ уведомления
 * @param {string} message - текст сообщения
 */
function showNotification(message) {
    // Простая реализация уведомления
    alert(message);
}
</script>

<style>
/**
 * Стили компонента
 * Рекомендуется вынести в отдельный файл style.css
 */

/* Контейнер */
.catalog-list {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
}

/* Панель управления */
.catalog-list-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 4px;
}

/* Сортировка */
.catalog-list-sort {
    display: flex;
    align-items: center;
    gap: 10px;
}

.catalog-list-sort-label {
    font-weight: 500;
    color: #333;
}

.catalog-list-sort-select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background: #fff;
    cursor: pointer;
}

/* Количество */
.catalog-list-count {
    color: #666;
    font-size: 14px;
}

/* Сетка товаров */
.catalog-list-items {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
}

/* Карточка товара */
.catalog-list-item {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    overflow: hidden;
    transition: box-shadow 0.3s ease;
    background: #fff;
}

.catalog-list-item:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

/* Изображение */
.catalog-list-item-image {
    position: relative;
    width: 100%;
    aspect-ratio: 1;
    background: #f5f5f5;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.catalog-list-item-image img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.catalog-list-item-no-image {
    color: #999;
    font-size: 14px;
}

/* Бейджы */
.catalog-list-item-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.catalog-list-item-badge-out {
    background: #ffebee;
    color: #c62828;
}

/* Контент */
.catalog-list-item-content {
    padding: 15px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

/* Название */
.catalog-list-item-name {
    font-size: 16px;
    font-weight: 600;
    line-height: 1.3;
}

.catalog-list-item-name a {
    color: #333;
    text-decoration: none;
}

.catalog-list-item-name a:hover {
    color: #0066cc;
}

/* Артикул */
.catalog-list-item-code {
    font-size: 12px;
    color: #666;
}

/* Описание */
.catalog-list-item-preview {
    font-size: 13px;
    color: #666;
    line-height: 1.4;
}

/* Остаток */
.catalog-list-item-quantity {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
}

.stock-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.stock-indicator-in {
    background: #4caf50;
}

.stock-indicator-out {
    background: #f44336;
}

.catalog-list-item-quantity.in-stock {
    color: #2e7d32;
}

.catalog-list-item-quantity.out-of-stock {
    color: #c62828;
}

/* Цена */
.catalog-list-item-price {
    margin-top: auto;
}

.price-value {
    font-size: 20px;
    font-weight: 700;
    color: #333;
}

.price-on-request {
    font-size: 14px;
    font-weight: 400;
    color: #666;
}

/* Кнопки */
.catalog-list-item-actions {
    margin-top: 10px;
}

.catalog-list-btn-buy,
.catalog-list-btn-notify {
    width: 100%;
    padding: 10px 16px;
    border: none;
    border-radius: 4px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.catalog-list-btn-buy {
    background: #0066cc;
    color: #fff;
}

.catalog-list-btn-buy:hover {
    background: #0052a3;
}

.catalog-list-btn-notify {
    background: #e0e0e0;
    color: #666;
}

.catalog-list-btn-notify:hover {
    background: #d0d0d0;
}

/* Пустое состояние */
.catalog-list-empty {
    text-align: center;
    padding: 40px;
    color: #666;
    font-size: 16px;
}

/* Адаптивность */
@media (max-width: 768px) {
    .catalog-list-controls {
        flex-direction: column;
        gap: 15px;
    }
    
    .catalog-list-items {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    }
}
</style>