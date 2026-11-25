<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
  die();
}

$MESS['CUSTOM_IBLOCK_GROUPED_LIST_ERR_MODULE'] = 'Не подключен обязательный модуль iblock';
$MESS['CUSTOM_IBLOCK_GROUPED_LIST_ERR_CACHE_TIME'] = 'Некорректное значение CACHE_TIME (#CACHE_TIME#): время кеширования не может быть отрицательным.';
$MESS['CUSTOM_IBLOCK_GROUPED_LIST_ERR_FILTER_NAME_TYPE'] = 'Некорректный внешний фильтр #FILTER_NAME# (получен #ACTUAL_TYPE# вместо array): глобальная переменная фильтра должна быть массивом.';
$MESS['CUSTOM_IBLOCK_GROUPED_LIST_ERR_SOURCE_EMPTY'] = 'Не задан источник данных (IBLOCK_ID = #IBLOCK_ID#, IBLOCK_TYPE = \'#IBLOCK_TYPE#\'): укажите ID инфоблока или символьный код типа инфоблока.';
$MESS['CUSTOM_IBLOCK_GROUPED_LIST_ERR_IBLOCK_TYPE_NOT_FOUND'] = 'Тип инфоблока \'#IBLOCK_TYPE#\' не найден в базе данных';
$MESS['CUSTOM_IBLOCK_GROUPED_LIST_ERR_IBLOCK_NOT_FOUND'] = 'Инфоблок с ID #IBLOCK_ID# не найден в базе данных.';
$MESS['CUSTOM_IBLOCK_GROUPED_LIST_ERR_IBLOCK_INACTIVE'] = 'Инфоблок с ID #IBLOCK_ID# неактивен (текущее значение ACTIVE: \'#ACTIVE#\').';
$MESS['CUSTOM_IBLOCK_GROUPED_LIST_ERR_IBLOCK_TYPE_MISMATCH'] = 'Конфликт параметров: инфоблок с ID #IBLOCK_ID# имеет тип \'#ACTUAL_IBLOCK_TYPE#\', но передан IBLOCK_TYPE = \'#IBLOCK_TYPE#\'.';
$MESS['CUSTOM_IBLOCK_GROUPED_LIST_ERR_NO_IBLOCKS_FOR_TYPE'] = 'Для типа инфоблока \'#IBLOCK_TYPE#\' не найдено ни одного активного инфоблока.';
