**WHLS API** 

- Формат запроса 
- Формат ответа  
  - application/json 
- Поля ответа 
- Сообщения  
  - Формат сообщений 
  - Типы сообщений 
- Состояния товара 
- Атрибуты товаров 
- Метки корзины 
- Права пользователя 
- Общие методы  
  - Получение токена для авторизации 
  - Получение информации о пользователе 
  - Получение списка складов 
  - Получение способов доставки 
- Поиск по артикулу и бренду  
  - Поиск артикулов производителей 
  - Получение товаров в наличии по артикулу производителя 
  - Получение предложений по списку артикулов 
  - Получение списка артикулов по коду поставщика 
- Полная информация по конкретному предложению  
  - Получение информации о списке предложений 
  - Информация о предложении 
  - Информация о товаре по артикулу поставщика 
- Работа с корзиной  
  - Добавление товара в корзину 
  - Изменение количества товара в корзине 
  - Удаление товара из корзины 
  - Получение списка корзин 
  - Получение товаров в корзине 
  - Удаление корзин 
- Заказ товара  
  - Заказ товара по идентификатору предложения 
  - Предварительный просмотр заказа товара по идентификатору предложения 
  - Заказ товаров из корзины 
  - Предварительный просмотр заказа товаров из корзины 
  - Получение списка заказанных товаров 
  - Отмена заказа 
- Построение каталога поиска по марке/модели  
- Получение брендов-производителей транспортных средств 
- Получение моделей транспортных средств 
- Получение категорий товаров по модели транспортного средства 
- Получение товаров в наличии по модели и наименованию товара 

**Формат запроса** 

Адрес:[ https://whls.euroauto.ru/api.](https://whls.euroauto.ru/api) 

Параметры запросов методами GET, DELETE нужно передавать в URL метода API. 

Параметры запросов методами POST, PUT нужно отправлять в формате application/x- www-form-urlencoded в теле запроса. 

**Формат ответа** 

Формат ответа регулируется заголовком Accept. 

Например: Accept: application/json. 

Авторизационные данные (token), так же необходимо указывать в заголовке.  Например: Authorization: Bearer + token 

**application/json** 

Для получения данных в формате json необходимо указать в заголовке Accept значение application/json. 

**Поля ответа** 



|**Наименование** |**Тип** |**Описание** |
| - | - | - |
|**data** |array |Результат выполнения вызываемого метода. |



|**messages** |array |<p>Список сообщений, который может содержать сообщения об ограничениях в возвращаемых данных. </p><p>Например ограничение возвращаемых данных с определенных складов по причине превышения количества разрешенных запросов. </p>|
| - | - | :- |
|**time** |float |Время обработки запроса. |

**Сообщения** 

**Формат сообщений** 



|**Наименование поля** |**Тип** |**Описание** |
| :-: | - | - |
|**level** |string |Уровень сообщения. |
|**code** |integer |Уникальный код для типа сообщения. |
|**text** |string |Текст сообщения. |

**Уровни сообщений** 

1. info — Какая-либо информация не влияющая на работоспособность API. 
1. warning — Предупреждение свидетельствующее о каких-либо ограничениях о проблемах связанных со взаимодействием с API в будущем (например: 

приближение к максимальному количеству запросов, запланированные технические работы, низкая сумма на балансе). 

3. critical — Важное предупреждение связанное с какими-либо ограничениями во взаимодействии с API (например ограничение выдачи по причине превышения максимального количества запросов). 

**Типы сообщений** 



|**Код** |**Уровень** |**Сообщение** |
| - | - | - |
|100 |warning |Приближение количества запросов к максимальному. |
|200 |critical |Достигнуто максимальное количество запросов. |

**Состояния товара** 



|**Наименование** |**Описание** |
| - | - |
|**new** |Новый товар. |
|**used** |<p>Товар бывший в употреблении. </p><p>Как правило в attributes.wearout указывается процент износа. </p>|

**Атрибуты товаров** 



|**Наименование** |**Тип** |**По умолчанию (нет в списке атрибутов товара)** |**Описание** |
| - | - | :-: | - |
|**wearout** |int |Износа нет |Процент износа товара бывшего в употреблении. |
|**weight** |float |Вес неизвестен |Вес товара в кг. |

**Метки корзины** 

Для реализации логики разделения корзин например между клиентами пользователя API или по какому-то другому принципу может быть использован механизм уникального набора меток для каждой корзины. 

Метки необходимы при первом создании корзины. 

Поиск корзин происходит по вхождению указанного набора меток в набор меток присвоенный корзине при создании. 

Метки в запросах задаются через параметры, например: labels[foo]=1&labels[bar]=2. Возможные варианты использования: 

- при создании корзины (во время первого добавления товара) однократно задается уникальный набор меток, а потом используется cart\_id полученный в результате; 
- все взаимодействие с корзиной (добавление, изменение, удаление и получение) осуществляется посредством меток. 

**Права пользователя** 



|**Название** |**Описание** |
| - | - |
|**retail\_offers** |Просмотр розничных предложений |
|**order** |Заказ товаров |

**Общие методы** 

**Получение токена для авторизации** 

POST /auth **Параметры** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**login** |string |да |Логин для входа в API. |
|**password** |string |да |Пароль для входа в API. |

**Формат ответа** 



|**Наименование поля** |**Тип** |**Описание** |
| :-: | - | - |
|**token** |string |Токен для авторизации через Bearer Token. |
|**expires** |integer |Время (unixtime) окончания срока действия токена. |

**Получение информации о пользователе** 

GET /user **Формат ответа** 



|**Наименование поля** |**Тип** |**Описание** |
| - | - | - |
|**user** |object |Информация о текущем пользователе. |
|**permissions** |object |Права пользователя. |
|**permissions.own[]** |array |[Права ](https://wiki.euroauto.ru/display/base/WHLS+API#WHLSAPI-ÐÑÐ°Ð²Ð°Ð¿Ð¾Ð»ÑÐ·Ð¾Ð²Ð°ÑÐµÐ»Ñ)текущего пользователя. |
|**permissions.granted[]** |array |Права предоставленные другими пользователями. |
|**permissions.granted[].user** |object |Информация о пользователе предоставившем права. |
|**permissions.granted[].user.id** |string |Идентификатор пользователя. |
|**permissions.granted[].user.name** |string |Имя пользователя. |
|**permissions.granted[].permissions** |array |[Права ](https://wiki.euroauto.ru/display/base/WHLS+API#WHLSAPI-ÐÑÐ°Ð²Ð°Ð¿Ð¾Ð»ÑÐ·Ð¾Ð²Ð°ÑÐµÐ»Ñ)предоставленные пользователем. |




|**settings** |да |Настройки пользователя. |
| - | - | :- |
|**settings.delivery** |нет |Настройки доставки. |
|**settings.delivery.default[]** |нет |Доставка по умолчанию. |
|**settings.delivery.default[].offer\_id** |да |Шаблон идентификатора предложения (wildcard). |
|**settings.delivery.default[].delivery** |да |Способ доставки. |
|**settings.delivery.default[].delivery.id** |да |Идентификатор способа доставки. |
|**settings.delivery.default[].delivery.comment** |да |Комментарий. |

**Получение списка складов** 

GET /stores **Формат ответа** 



|**Наименование поля** |**Тип** |**Обязателен** |**Описание** |
| :-: | - | - | - |
|**stores[]** |array |да |Массив складов. |
|**stores[].id** |string |да |Идентификатор. |
|**stores[].name** |string |да |Наименование. |
|**stores[].address** |string |да |Адрес. |
|**stores[].phone** |string |нет |Телефон. |
|**stores[].coordinates[]** |array |нет |Массив координат ([широта, долгота]). |
|**stores[].delivery[]** |array |да |Список идентификаторов способов доставки. |
|**delivery[]** |array |да |Массив способов доставки (ключ = идентификатор способа доставки). |
|**delivery[].name** |string |да |Наименование способа доставки. |

**Получение способов доставки** 

GET /delivery/methods **Формат ответа** 



|**Наименование поля** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**delivery[]** |array |да |Массив способов доставки. |
|**delivery[].id** |string |да |Идентификатор. |
|**delivery[].name** |string |да |Название. |
|**delivery[].point** |object |нет |Описание точки выдачи. |
|**delivery[].point.id** |string |да |Идентификатор точки. |
|**delivery[].point.name** |string |да |Наименование точки. |
|**delivery[].point.address** |string |да |Адрес. |
|**delivery[].point.phone** |string |нет |Телефон. |
|**delivery[].point.coordinates[]** |array |нет |Массив способов доставки (ключ = идентификатор способа доставки). |

**Поиск по артикулу и бренду** 

**Поиск артикулов производителей** 

GET /products/manufacturers/codes 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**code** |string |да |Артикул производителя. |



|**manufacturer\_name** |string |нет |<p>Наименование производителя. </p><p>Поддерживаются wildcards (например \*knecht) при условии, что задан хотя бы один символ наименования (за исключением \*). </p>|
| - | - | - | :- |

**Формат ответа** 

Ответ возвращается в виде массива найденных артикулов. 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**code** |string |да |` `Артикул производителя. |
|**manufacturer** |object |да |Производитель товара. |
|**manufacturer.id** |string |да |Идентификатор производителя товара. |
|**manufacturer.name** |string |да |Наименование производителя товара. |
|**manufacturer.country** |object |нет |Страна произовдителя товара. |
|**manufacturer.country.id** |string |да |Идентификатор страны. |
|**manufacturer.country.name** |string |да |Наименование страны. |
|**name** |object |да |Наименование. |
|**name.id** |string |да |Идентификатор наименования. |



|**name.name** |string |да |Наименование. |
| - | - | - | - |
|**attributes** |object |нет |Различные атрибуты, например: размер, вес. |

**Получение товаров в наличии по артикулу производителя** 

GET /offers/products/manufacturers/{manufacturer\_id}/{type} **Параметры в URL** 



|**Наименование** |**Описание** |
| - | - |
|**manufacturer\_id** |Идентификатор компании-производителя. |
|**type** |<p>Тип товара. Возможные значения: </p><p>- new — новые товары; </p><p>- used — товары бывшие в употреблении. </p>|

**Параметры** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**code** |string |да |Артикул производителя. |
|**replacements** |boolean (true, false) |нет |Возвращать ли товары-аналоги. |
|**from** |string |нет |Возвращать строки из массива offers после указанного offer\_id. |
|**store\_id[]** |string[] |нет |Массив идентификаторов складов. |



|**delivery\_id[]** |string[] |нет |Массив идентификаторов способов доставки. |
| - | - | - | :- |
|**limit** |integer |нет |<p>Ограничение возвращенных строк из массива offers. </p><p>По умолчанию: 30. </p><p>Максимальное значение: 101. </p>|

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**manufacturer\_codes[]** |array |да |<p>Список найденный артикулов производителей. </p><p>Возвращаются в виде ключ-значение. </p>|
|**manufacturer\_codes[].code** |string |да |Артикул производителя. |
|**manufacturer\_codes[].manufacturer** |object |да |Описание компании- производителя. |
|**manufacturer\_codes[].manufacturer.id** |string |да |Идентификатор компании- производителя. |
|**manufacturer\_codes[].manufacturer.name** |string |да |Наименование компании- производителя. |
|**manufacturer\_codes[].media** |object |нет |Список ссылок на медиафайлы с описанием товара. |



<table><tr><th colspan="1" rowspan="2"><b>manufacturer_codes[].media.images</b> </th><th colspan="1" rowspan="2">array </th><th colspan="1" rowspan="2">да </th><th colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></th></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображения. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>products[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Артикулы поставщика. </td></tr>
<tr><td colspan="1"><b>products[].name</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1"><b>products[].name.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор наименования товара. </td></tr>
<tr><td colspan="1"><b>products[].name.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>products[].condition</b> </td><td colspan="1" rowspan="2">string </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom">Состояние товара.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>products[].manufacturer_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Ключ описания товара производителя в manufacturer_codes[]. </td></tr>
<tr><td colspan="1"><b>products[].supplier_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1"><p>Артикул поставщика. </p><p>Может быть указан например в документации к заказу. </p></td></tr>
<tr><td colspan="1"><b>products[].comment</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Комментарий к товару. </td></tr>
</table>



<table><tr><th colspan="1" rowspan="3"><b>products[].attributes</b> </th><th colspan="1" rowspan="3">object </th><th colspan="1" rowspan="3">нет </th><th colspan="1" valign="bottom">Атрибуты товара. </th></tr>
<tr><td colspan="1" valign="bottom">В результате данного метода возвращается сокращенный набор атрибутов, полный список доступен в полной информации </td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>products[].media</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Список ссылок на медиафайлы с описанием товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>products[].media.images[]</b> </td><td colspan="1" rowspan="2">array </td><td colspan="1" rowspan="2">нет </td><td colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>products[].media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображение. </td></tr>
<tr><td colspan="1"><b>products[].media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>products[].bundle</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Информация о принадлежности товара к комплекту. </td></tr>
<tr><td colspan="1"><b>products[].bundle.contains</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список идентификаторов товаров, которые содержит комплект. </td></tr>
<tr><td colspan="1"><b>products[].bundle.contained_in</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список идентификаторов товаров-комплектов, которые содержат данный товар. </td></tr>
</table>



|**products[].bundle.split** |boolean (true, false) |да |<p>true - позицию комплекта можно приобрести отдельно </p><p>false - можно приобрести только комплект целиком </p>|
| - | :- | - | :- |
|**offers[]** |array |да |Список предложений. |
|**offers[].product\_id** |string |да |Артикул поставщика (ключ в products). |
|**offers[].quantity** |integer |да |Количество товара доступное для заказа. |
|**offers[].price** |float |да |Цена. |
|**offers[].store** |string |да |Ключ описания склада в stores[]. |
|**offers[].labels** |object |нет |<p>Метки присвоенные предложению поставщиком. </p><p>Здесь могут возвращаться например: </p><p>▪  название </p><p>акции на товар; особенности заказа товара (оплата только за наличный расчет). </p><p>▪ </p>|



|**stores[]** |array |да |<p>Список складов, на которых доступен данный товар. </p><p>Ключом является идентификатор точки выдачи. </p>|
| - | - | - | :- |
|**stores[].address** |string |да |Адрес. |

**Получение предложений по списку артикулов** 

GET /offers/products/{product\_id,...} **Параметры в URL** 



|**Наименование** |**Тип** |**Описание** |
| - | - | - |
|**product\_id** |array |Список идентификаторов товаров разделенных запятой. Можно указать не более 10 идентификаторов  |

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**manufacturer\_codes[]** |array |да |<p>Список найденный артикулов производителей. </p><p>Возвращаются в виде ключ-значение. </p>|
|**manufacturer\_codes[].code** |string |да |Артикул производителя. |
|**manufacturer\_codes[].manufacturer** |object |да |Описание компании- производителя. |
|**manufacturer\_codes[].manufacturer.id** |string |да |Идентификатор компании- производителя. |
|**manufacturer\_codes[].manufacturer.name** |string |да |Наименование компании- производителя. |



<table><tr><th colspan="1"><b>manufacturer_codes[].media</b> </th><th colspan="1">object </th><th colspan="1">нет </th><th colspan="1">Список ссылок на медиафайлы с описанием товара. </th></tr>
<tr><td colspan="1" rowspan="2"><b>manufacturer_codes[].media.images</b> </td><td colspan="1" rowspan="2">array </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображения. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>products[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Артикулы поставщика. </td></tr>
<tr><td colspan="1"><b>products[].name</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1"><b>products[].name.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор наименования товара. </td></tr>
<tr><td colspan="1"><b>products[].name.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>products[].condition</b> </td><td colspan="1" rowspan="2">string </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom">Состояние товара.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>products[].manufacturer_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Ключ описания товара производителя в manufacturer_codes[]. </td></tr>
</table>



<table><tr><th colspan="1"><b>products[].supplier_code</b> </th><th colspan="1">string </th><th colspan="1">нет </th><th colspan="1"><p>Артикул поставщика. </p><p>Может быть указан например в документации к заказу. </p></th></tr>
<tr><td colspan="1"><b>products[].comment</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Комментарий к товару. </td></tr>
<tr><td colspan="1" rowspan="3"><b>products[].attributes</b> </td><td colspan="1" rowspan="3">object </td><td colspan="1" rowspan="3">нет </td><td colspan="1" valign="bottom">Атрибуты товара. </td></tr>
<tr><td colspan="1" valign="bottom">В результате данного метода возвращается сокращенный набор атрибутов, полный список доступен в полной информации </td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>products[].media</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Список ссылок на медиафайлы с описанием товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>products[].media.images[]</b> </td><td colspan="1" rowspan="2">array </td><td colspan="1" rowspan="2">нет </td><td colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>products[].media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображение. </td></tr>
<tr><td colspan="1"><b>products[].media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>products[].bundle</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Информация о принадлежности товара к комплекту. </td></tr>
</table>



|**products[].bundle.contains** |array |нет |Список идентификаторов товаров, которые содержит комплект. |
| - | - | - | :- |
|**products[].bundle.contained\_in** |array |нет |Список идентификаторов товаров-комплектов, которые содержат данный товар. |
|**products[].bundle.split** |boolean (true, false) |да |<p>true - позицию комплекта можно приобрести отдельно </p><p>false - можно приобрести только комплект целиком </p>|
|**offers[]** |array |да |Список предложений. |
|**offers[].product\_id** |string |да |Артикул поставщика (ключ в products). |
|**offers[].quantity** |integer |да |Количество товара доступное для заказа. |
|**offers[].price** |float |да |Цена. |
|**offers[].store** |string |да |Ключ описания склада в stores[]. |



|**offers[].labels** |object |нет |<p>Метки присвоенные предложению поставщиком. </p><p>Здесь могут возвращаться например: </p><p>- название акции на товар; </p><p>- особенности заказа товара (оплата только за наличный расчет). </p>|
| - | - | - | :- |
|**stores[]** |array |да |<p>Список складов, на которых доступен данный товар. </p><p>Ключом является идентификатор точки выдачи. </p>|
|**stores[].address** |string |да |Адрес. |
|**delivery[]** |array |да |Способы доставки. |
|**delivery[].id** |string |да |Идентификатор способа доставки. |
|**delivery[].name** |string |да |Название способа доставки. |
|**delivery[].store** |object |нет |Склад на который будет доставлен товар для самовывоза. |
|**delivery[].store.id** |string |да |Идентификатор склада. |
|**delivery[].store.address** |string |да |Адрес склада. |
|**delivery[].store.phone** |string |нет |Телефон склада. |



|**delivery[].store.coordinates** |array |нет |<p>Координаты. </p><p>coordinates[0] - широта </p><p>coordinates[0] - долгота </p>|
| - | - | - | - |

**Получение списка артикулов по коду поставщика** 

Возвращает список артикулов (уникальных идентификаторов в рамках API) по внутреннему коду товара в системе поставщика. 

Может быть полезен например при сверке получаемых товаров с товарами в заказе (в случае если поставщик указывает внутренней код в API и документации к заказу). 

GET /products/suppliers/codes 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**type** |string |да |<p>Тип товара. </p><p>used - б/у товары </p>|
|**code** |string |да |<p>Код поставщика. </p><p>Обычно указывается в products[].supplier\_code. </p>|

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**products[]** |array |да |Массив найденных артикулов. |
|**products[].id** |string |да |Артикул поставщика. |
|**products[]** |array |да |Артикулы поставщика. |
|**products[].name** |object |да |Наименование товара. |
|**products[].name.id** |string |да |Идентификатор наименования товара. |



<table><tr><th colspan="1"><b>products[].name.name</b> </th><th colspan="1">string </th><th colspan="1">да </th><th colspan="1">Наименование товара. </th></tr>
<tr><td colspan="1" rowspan="2"><b>products[].condition</b> </td><td colspan="1" rowspan="2">string </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom">Состояние товара.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>products[].manufacturer_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Ключ описания товара производителя в manufacturer_codes[]. </td></tr>
<tr><td colspan="1"><b>products[].supplier_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1"><p>Артикул поставщика. </p><p>Может быть указан например в документации к заказу. </p></td></tr>
<tr><td colspan="1"><b>products[].comment</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Комментарий к товару. </td></tr>
<tr><td colspan="1" rowspan="2"><b>products[].attributes</b> </td><td colspan="1" rowspan="2">object </td><td colspan="1" rowspan="2">нет </td><td colspan="1" valign="bottom">Атрибуты товара.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>products[].media</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Список ссылок на медиафайлы с описанием товара. </td></tr>
<tr><td colspan="1"><b>products[].media.images[]</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список ссылок на изображения товара. </td></tr>
<tr><td colspan="1"><b>products[].media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображение. </td></tr>
<tr><td colspan="1"><b>products[].media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>products[].bundle</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Информация о принадлежности товара к комплекту. </td></tr>
<tr><td colspan="1"><b>products[].bundle.contains</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список идентификаторов товаров, которые содержит комплект. </td></tr>
</table>



|**products[].bundle.contained\_in** |array |нет |Список идентификаторов товаров-комплектов, которые содержат данный товар. |
| - | - | - | :- |
|**products[].bundle.split** |boolean (true, false) |да |<p>true - позицию комплекта можно приобрести отдельно </p><p>false - можно приобрести только комплект целиком </p>|

**Полная информация по конкретному предложению** 

**Получение информации о списке предложений** 

GET /v3/offers 

GET /v3/offers/<offer\_id> 

Получение одного предложения: /v2/offers/5-1037-1414608-0-0. 

Получение нескольких предложений: /v2/offers?offer\_ids[]=5-1037-1414608-0- 0&offer\_ids[]=5-1037-1414610-0-0. 

**Параметры в URL** 



|**Наименование** |**Тип** |**Описание** |
| - | - | - |
|**offer\_id** |array |Список идентификаторов предложений разделенных запятой. Можно указать не более 10 идентификаторов  |

**Параметры** 



|**Наименование** |**Тип** |**Описание** |
| - | - | - |
|**offer\_ids** |array |Список идентификаторов предложений разделенных запятой. Можно указать не более 10 идентификаторов  |

**Формат ответа** 



<table><tr><th colspan="1"><b>Наименование поля</b> </th><th colspan="1"><b>Тип</b> </th><th colspan="1"><b>Обязательно</b> </th><th colspan="1"><b>Описание</b> </th></tr>
<tr><td colspan="1"><b>manufacturer_codes[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1"><p>Список найденный артикулов производителей. </p><p>Возвращаются в виде ключ-значение. </p></td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].code</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Артикул производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].manufacturer</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Описание компании- производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].manufacturer.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор компании- производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].manufacturer.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование компании- производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Список ссылок на медиафайлы с описанием товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>manufacturer_codes[].media.images</b> </td><td colspan="1" rowspan="2">array </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображения. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>products[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Артикулы поставщика. </td></tr>
</table>




<table><tr><th colspan="1"><b>products[].name</b> </th><th colspan="1">object </th><th colspan="1">да </th><th colspan="1">Наименование товара. </th></tr>
<tr><td colspan="1"><b>products[].name.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор наименования товара. </td></tr>
<tr><td colspan="1"><b>products[].name.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>products[].condition</b> </td><td colspan="1" rowspan="2">string </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom">Состояние товара.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>products[].manufacturer_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Ключ описания товара производителя в manufacturer_codes[]. </td></tr>
<tr><td colspan="1"><b>products[].supplier_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1"><p>Артикул поставщика. </p><p>Может быть указан например в документации к заказу. </p></td></tr>
<tr><td colspan="1"><b>products[].comment</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Комментарий к товару. </td></tr>
<tr><td colspan="1" rowspan="3"><b>products[].attributes</b> </td><td colspan="1" rowspan="3">object </td><td colspan="1" rowspan="3">нет </td><td colspan="1" valign="bottom">Атрибуты товара. </td></tr>
<tr><td colspan="1" valign="bottom">В результате данного метода возвращается сокращенный набор атрибутов, полный список доступен в полной информации </td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>products[].media</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Список ссылок на медиафайлы с описанием товара. </td></tr>
</table>



<table><tr><th colspan="1" rowspan="2"><b>products[].media.images[]</b> </th><th colspan="1" rowspan="2">array </th><th colspan="1" rowspan="2">нет </th><th colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></th></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>products[].media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображение. </td></tr>
<tr><td colspan="1"><b>products[].media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>products[].bundle</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Информация о принадлежности товара к комплекту. </td></tr>
<tr><td colspan="1"><b>products[].bundle.contains</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список идентификаторов товаров, которые содержит комплект. </td></tr>
<tr><td colspan="1"><b>products[].bundle.contained_in</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список идентификаторов товаров-комплектов, которые содержат данный товар. </td></tr>
<tr><td colspan="1"><b>products[].bundle.split</b> </td><td colspan="1">boolean (true, false) </td><td colspan="1">да </td><td colspan="1"><p>true - позицию комплекта можно приобрести отдельно </p><p>false - можно приобрести только комплект целиком </p></td></tr>
<tr><td colspan="1"><b>offers[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Список предложений. </td></tr>
<tr><td colspan="1"><b>offers[].product_id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Артикул поставщика (ключ в products). </td></tr>
</table>



|**offers[].quantity** |integer |да |Количество товара доступное для заказа. |
| - | - | - | :- |
|**offers[].price** |float |да |Цена. |
|**offers[].store** |string |да |Ключ описания склада в stores[]. |
|**offers[].labels** |object |нет |<p>Метки присвоенные предложению поставщиком. </p><p>Здесь могут возвращаться например: </p><p>- название акции на товар; </p><p>- особенности заказа товара (оплата только за наличный расчет). </p>|
|**stores[]** |array |да |<p>Список складов, на которых доступен данный товар. </p><p>Ключом является идентификатор точки выдачи. </p>|
|**stores[].address** |string |да |Адрес. |
|**delivery[]** |array |да |Способы доставки. |
|**delivery[].id** |string |да |Идентификатор способа доставки. |
|**delivery[].name** |string |да |Название способа доставки. |



|**delivery[].offers[]** |array |да |<p>Список параметров доставки для каждого предложения. </p><p>Ключом является идентификатор предложения. </p>|
| - | - | - | :- |
|**delivery[].offers[<offer\_id>].time** |array |нет |Информация о времени доставки. |
|**delivery[].offers[<offer\_id>].time.min** |integer |да |<p>Предполагаемое минимальное время доставки в формате unixtime. </p><p>Расчёт времени на данный момент находится в процессе реализации, параметр возвращается для упрощения интеграций предполагающих его использование. </p>|
|**delivery[].point** |object |нет |Склад на который будет доставлен товар для самовывоза. |
|**delivery[].point.id** |string |да |Идентификатор склада. |
|**delivery[].point.address** |string |да |Адрес склада. |
|**delivery[].point.phone** |string |нет |Телефон склада. |
|**delivery[].point.coordinates** |array |нет |<p>Координаты. </p><p>coordinates[0] - широта </p><p>coordinates[0] - долгота </p>|

**Информация о предложении** 

GET /offers/{offer\_id} **Параметры в URL** 



|**Наименование** |**Тип** |**Описание** |
| - | - | - |
|**offer\_id** |string |Идентификатор предложения |

**Формат ответа** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**offer** |object |да |Параметры предложения. |
|**offer.id** |string |да |Идентификатор предложения. |
|**offer.store** |string |да |Идентификатор склада. |
|**offer.product\_id** |string |да |Артикул. |
|**offer.quantity** |int |да |Количество единиц товара. |
|**offer.price** |float |да |Цена единицы товара. |
|**offer.labels** |object |нет |<p>Метки присвоенные предложению поставщиком. </p><p>Здесь могут возвращаться например: </p><p>- название акции на товар; </p><p>- особенности заказа товара (оплата только за наличный расчет). </p>|
|**product** |object |да ||
|**product.condition** |string |да |Состояние товара. |
|**product.name** |object |да |Наименование товара. |



<table><tr><th colspan="1"><b>product.name.id</b> </th><th colspan="1">string </th><th colspan="1">да </th><th colspan="1">Идентификатор наименования товара. </th></tr>
<tr><td colspan="1"><b>product.name.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование. </td></tr>
<tr><td colspan="1"><b>product.comment</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Комментарий к товару. </td></tr>
<tr><td colspan="1"><b>product.media</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Список ссылок на медиафайлы с описанием товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>product.media.images[]</b> </td><td colspan="1" rowspan="2">array </td><td colspan="1" rowspan="2">нет </td><td colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации о товаре.  </p></td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>product.media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображение. </td></tr>
<tr><td colspan="1"><b>product.media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>product.media.videos[]</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список ссылок на видео- файлы. </td></tr>
<tr><td colspan="1"><b>product.media.videos[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на видео. </td></tr>
<tr><td colspan="1"><b>product.media.videos[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру видео (обычно в формате image/gif). </td></tr>
<tr><td colspan="1" rowspan="2"><b>product.attributes</b> </td><td colspan="1" rowspan="2">object </td><td colspan="1" rowspan="2">нет </td><td colspan="1" valign="bottom">Атрибуты товара.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>manufacturer_code</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Описание товара от производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_code.code</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Артикул производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_code.manufacturer</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Описание производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_code.manufacturer.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор компании- производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_code.manufacturer.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование компании- производителя. </td></tr>
</table>



|**store** |object |да |Описание склада. |
| - | - | - | - |
|**store.id** |string |да |Идентификатор склада. |
|**store.address** |string |да |Адрес склада. |
|**store.phone** |string |нет |Телефон склада. |
|**store.coordinates[]** |array |нет |Координаты. coordinates[0] - широта coordinates[0] - долгота |
|**delivery[]** |array |да |Способы доставки. |
|**delivery[].id** |string |да |Идентификатор способа доставки. |
|**delivery[].name** |string |да |Название способа доставки. |
|**delivery[].point** |object |нет |Склад на который будет доставлен товар для самовывоза. |
|**delivery[].point.id** |string |да |Идентификатор склада. |
|**delivery[].point.address** |string |да |Адрес склада. |
|**delivery[].point.phone** |string |нет |Телефон склада. |
|**delivery[].point.coordinates** |array |нет |Координаты. coordinates[0] - широта coordinates[0] - долгота |

**Информация о товаре по артикулу поставщика** 

GET /products/{product\_id} **Параметры в URL** 



|**Наименование** |**Тип** |**Параметры** |
| - | - | - |
|**product\_id** |string |Артикул поставщика. |

**Формат ответа** 



<table><tr><th colspan="1"><b>Наименование поля</b> </th><th colspan="1"><b>Тип</b> </th><th colspan="1"><b>Обязательно</b> </th><th colspan="1"><b>Описание</b> </th></tr>
<tr><td colspan="1"><b>product.condition</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Состояние товара. </td></tr>
<tr><td colspan="1"><b>product.name</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1"><b>product.name.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор наименования товара. </td></tr>
<tr><td colspan="1"><b>product.name.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование. </td></tr>
<tr><td colspan="1"><b>product.comment</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Комментарий к товару. </td></tr>
<tr><td colspan="1"><b>product.media</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Список ссылок на медиафайлы с описанием товара. </td></tr>
<tr><td colspan="1"><b>product.media.images[]</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список ссылок на изображения товара. </td></tr>
<tr><td colspan="1"><b>product.media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображение. </td></tr>
<tr><td colspan="1"><b>product.media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>product.media.videos[]</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список ссылок на видео-файлы. </td></tr>
<tr><td colspan="1"><b>product.media.videos[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на видео. </td></tr>
<tr><td colspan="1"><b>product.media.videos[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру видео (обычно в формате image/gif). </td></tr>
<tr><td colspan="1" rowspan="2"><b>product.attributes</b> </td><td colspan="1" rowspan="2">object </td><td colspan="1" rowspan="2">нет </td><td colspan="1" valign="bottom">Атрибуты товара.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>manufacturer_code</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Описание товара от производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_code.code</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Артикул производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_code.manufacturer</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Описание производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_code.manufacturer.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор компании- производителя. </td></tr>
</table>




|**manufacturer\_code.manufacturer.name** |string |да |Наименование компании- производителя. |
| - | - | - | :- |
|**compatibility** |object |нет |Совместимость товара. |
|**compatibility.vehicle[]** |array |нет |Совместимость товара с моделями автомобилей. |
|**compatibility.vehicle[].id** |string |да |Идентификатор модели. |
|**compatibility.vehicle[].manufacturer** |object |да |Описание производителя автомобиля. |
|**compatibility.vehicle[].manufacturer.id** |string |да |Идентификатор производителя. |
|**compatibility.vehicle[].manufacturer.name** |string |да |Наименование производителя. |
|**compatibility.vehicle[].name** |string |да |Наименование модели. |
|**compatibility.vehicle[].years** |array |да |<p>Годы выпуска модели (0 - год начала выпуска, 1 - год окончания выпуска). </p><p>Если первый элемент </p><p>= null, то подразумевается выпуск с момента выпуска первого поколения модели. </p><p>Если второй элемент = null, то подразумевается, что модель еще производится. </p>|

**Работа с корзиной** 

**Добавление товара в корзину** 

POST /carts/offers/{offer\_id} **Параметры в URL** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**offer\_id** |string |да |Идентификатор предложения. |

**Параметры** 



<table><tr><th colspan="1"><b>Наименование</b> </th><th colspan="1"><b>Тип</b> </th><th colspan="1"><b>Обязателен</b> </th><th colspan="1"><b>Описание</b> </th></tr>
<tr><td colspan="1"><b>cart_id</b> </td><td colspan="1">string </td><td colspan="1" rowspan="3">Нет, если не указан ни один из параметров, то будет создана новая корзина. </td><td colspan="1">Идентификатор корзины. </td></tr>
<tr><td colspan="1" rowspan="2"><b>labels</b> </td><td colspan="1" rowspan="2">object </td><td colspan="1" valign="bottom">Метки корзины. </td></tr>
<tr><td colspan="1" valign="top"><p>Будет создана корзина с указанными метками, если ещё не существует. </p><p>Если существует корзина, которая содержит указанные метки и явно не указан cart_id, то товар будет добавлен в неё. </p></td></tr>
<tr><td colspan="1"><b>quantity</b> </td><td colspan="1">int </td><td colspan="1">да </td><td colspan="1">Необходимое количество единиц товара. </td></tr>
</table>



|**price** |float |нет |<p>Стоимость товара. </p><p>Может быть полезен, если нужна проверка актуальности цены например в случае кеширования данных на стороне клиента. </p><p>В случае если товара нет по указанной цене, то вернется ошибка. </p><p>Если параметр не указан, то товар будет добавлен в корзину по актуальной цене. </p>|
| - | - | - | - |
|**become** |string |нет |Идентификатор пользователя, для которого нужно создать заказ. |

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| :-: | - | - | - |
|**cart** |object |да |Описание корзины. |
|**cart.id** |string |да |Идентификатор корзины. |
|**item** |object |да |Описание товара в корзине. |
|**item.id** |string |да |Идентификатор товара в корзине. |
|**item.quantity** |int |да |Текущее количество единиц товара в корзине. |
|**item.price** |float |да |Цена единицы товара товара. |

**Изменение количества товара в корзине** 

PUT /carts/offers/{offer\_id} **Параметры в URL** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**offer\_id** |string |да |Идентификатор предложения. |

**Параметры** 



<table><tr><th colspan="1"><b>Наименование</b> </th><th colspan="1"><b>Тип</b> </th><th colspan="1"><b>Обязателен</b> </th><th colspan="1"><b>Описание</b> </th></tr>
<tr><td colspan="1"><b>cart_id</b> </td><td colspan="1">string </td><td colspan="1" rowspan="3">Обязателен как минимум один из параметров. Если указаны оба, то поиск корзины будет произведен и по cart_id, и по меткам. </td><td colspan="1">Идентификатор корзины. </td></tr>
<tr><td colspan="1" rowspan="2"><b>labels</b> </td><td colspan="1" rowspan="2">object </td><td colspan="1" valign="bottom">Метки корзины. </td></tr>
<tr><td colspan="1" valign="top"><p>Изменение товара происходит в корзине содержащей указанный набор меток. </p><p>Если будет найдено более одной корзины, то изменения будут применены ко всем корзинам. </p></td></tr>
<tr><td colspan="1"><b>quantity</b> </td><td colspan="1">int </td><td colspan="1">да </td><td colspan="1"><p>Необходимое количество единиц товара. </p><p>Данное значение заменит текущее количество единиц товара для указанного товара. </p></td></tr>
<tr><td colspan="1"><b>become</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Идентификатор пользователя, для которого нужно создать заказ. </td></tr>
</table>

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| :-: | - | - | - |
|**cart** |array |да |Описание корзины. |
|**cart.id** |string |да |Идентификатор корзины. |



|**cart.labels** |object |да |Метки корзины.|
| - | - | - | - |
|**item** |object |да |Описание товара в корзине. |
|**item.id** |string |да |Идентификатор товара в корзине. |
|**item.offer\_id** |string |да |Идентификатор предложения. |
|**item.quantity** |int |да |Текущее количество единиц товара в корзине. |
|**item.price** |float |да |Цена единицы товара товара. |

**Удаление товара из корзины** 

DELETE /carts/offers/{offer\_id} **Параметры в URL** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**offer\_id** |string |да |Идентификатор предложения. |

**Параметры** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**become** |string |нет |Идентификатор пользователя, для которого нужно создать заказ. |
|**cart\_id** |string ||Идентификатор корзины. |



<table><tr><th colspan="1" rowspan="2"><b>labels</b> </th><th colspan="1" rowspan="2">object </th><th colspan="1" rowspan="2"><p>Обязателен как минимум один из параметров. </p><p>Если указаны оба, то поиск корзины будет произведен и по cart_id, и по меткам. </p></th><th colspan="1" valign="bottom">Метки корзины. </th></tr>
<tr><td colspan="1" valign="top"><p>Удаление товара происходит из корзины содержащей указанный набор меток. </p><p>Если будет найдено более одной корзины, то товар с указанным offer_id будет удален из всех корзин. </p></td></tr>
</table>

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**cart** |array |да |Описание корзины. |
|**cart.id** |string |да |Идентификатор корзины. |
|**cart.labels** |object |да |Метки корзины.|
|**item** |object |да |Описание товара в корзине. |
|**item.id** |string |да |Идентификатор товара в корзине. |
|**item.offer\_id** |string |да |Идентификатор предложения. |

**Получение списка корзин** 

GET /carts **Параметры** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**cart\_id** |string ||Идентификатор корзины. |



|**labels** |object |<p>Нет, если не указан ни один из параметров, </p><p>то будут возвращены все корзины пользователя. </p>|Метки корзины.|
| - | - | :- | - |
|**from** |string |нет |<p>Идентификатор корзины после которого вернуть записи. </p><p>Порядок идентификаторов определяется порядком записей в результате запроса. </p><p>Для того чтобы получить следующую порцию данных нужно указать последний идентификатор корзины в списке. </p>|
|**limit** |int |нет |Вернуть указанное количество корзин. По умолчанию 10. |
|**become** |string |нет |Идентификатор пользователя, для которого нужно создать заказ. |

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| :-: | - | - | - |
|**carts[]** ||да |Список корзин. |
|**carts[].id** |string |да |Идентификатор корзины. |
|**carts[].labels** |object |да |Метки корзины.|
|**carts[].created\_at** |datetime |да |Дата создания корзины. |
|**carts[].items** |object |да |Информация о товарах в корзине. |
|**carts[].items.number** |int |да |Количество уникальных товаров в корзине. |
|**carts[].items.price** |float |да |Стоимость всех товаров в корзине. |
|**cursor** |object |да |Курсор. |
|**cursor.from** |string |да |Идентификатор записи после которой будут возвращены данные. |



|**cursor.limit** |int |да |Ограничение количества возвращаемых записей. |
| - | - | - | :- |

**Получение товаров в корзине** 

GET /carts/items **Параметры** 



<table><tr><th colspan="1"><b>Наименование</b> </th><th colspan="1"><b>Тип</b> </th><th colspan="1"><b>Обязателен</b> </th><th colspan="1"><b>Описание</b> </th></tr>
<tr><td colspan="1"><b>become</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Идентификатор пользователя, для которого нужно создать заказ. </td></tr>
<tr><td colspan="1"><b>cart_id</b> </td><td colspan="1">string </td><td colspan="1" rowspan="2"><p>Обязателен как минимум один из параметров. </p><p>Если указаны оба, то поиск корзины будет произведен и по cart_id, и по меткам. </p></td><td colspan="1">Идентификатор корзины. </td></tr>
<tr><td colspan="1"><b>labels</b> </td><td colspan="1">object </td><td colspan="1">Метки корзины.</td></tr>
</table>

**Формат ответа** 



<table><tr><th colspan="1"><b>Наименование поля</b> </th><th colspan="1"><b>Тип</b> </th><th colspan="1"><b>Обязательно</b> </th><th colspan="1"><b>Описание</b> </th></tr>
<tr><td colspan="1"><b>cart</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Параметры корзины. </td></tr>
<tr><td colspan="1"><b>cart.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор корзины. </td></tr>
<tr><td colspan="1" rowspan="2"><b>cart.labels</b> </td><td colspan="1" rowspan="2">object </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom">Метки корзины.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>cart.created_at</b> </td><td colspan="1">datetime </td><td colspan="1">да </td><td colspan="1">Дата создания корзины. </td></tr>
<tr><td colspan="1"><b>cart.items</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Информация о товарах в корзине. </td></tr>
<tr><td colspan="1"><b>cart.items.number</b> </td><td colspan="1">int </td><td colspan="1">да </td><td colspan="1">Количество уникальных товаров в корзине. </td></tr>
<tr><td colspan="1"><b>cart.items.price</b> </td><td colspan="1">float </td><td colspan="1">да </td><td colspan="1">Стоимость всех товаров в корзине. </td></tr>
<tr><td colspan="1"><b>items[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Список товаров в корзине. </td></tr>
</table>



<table><tr><th colspan="1"><b>items[].id</b> </th><th colspan="1">string </th><th colspan="1">да </th><th colspan="1">Идентификатор товара в корзине.  </th></tr>
<tr><td colspan="1"><b>items[].offer</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор предложения. </td></tr>
<tr><td colspan="1"><b>items[].store</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ключ описания склада в stores[]. </td></tr>
<tr><td colspan="1"><b>items[].quantity</b> </td><td colspan="1">int </td><td colspan="1">да </td><td colspan="1">Количество единиц товара. </td></tr>
<tr><td colspan="1"><b>items[].price</b> </td><td colspan="1">float </td><td colspan="1">да </td><td colspan="1">Цена единицы товара. </td></tr>
<tr><td colspan="1"><b>items[].product_id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Артикулы поставщиков. </td></tr>
<tr><td colspan="1"><b>products[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Артикулы поставщика. </td></tr>
<tr><td colspan="1"><b>products[].name</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1"><b>products[].name.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор наименования товара. </td></tr>
<tr><td colspan="1"><b>products[].name.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>products[].condition</b> </td><td colspan="1" rowspan="2">string </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom">Состояние товара.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>products[].manufacturer_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Ключ описания товара производителя в manufacturer_codes[]. </td></tr>
<tr><td colspan="1"><b>products[].supplier_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1"><p>Артикул поставщика. </p><p>Может быть указан например в документации к заказу. </p></td></tr>
<tr><td colspan="1"><b>products[].comment</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Комментарий к товару. </td></tr>
<tr><td colspan="1"><b>products[].attributes</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1" valign="bottom">Атрибуты товара.</td></tr>
</table>



<table><tr><th colspan="1"><b>products[].media</b> </th><th colspan="1"></th><th colspan="1"></th><th colspan="1">Список ссылок на медиафайлы с описанием товара. </th></tr>
<tr><td colspan="1" rowspan="2"><b>products[].media.images</b> </td><td colspan="1" rowspan="2"></td><td colspan="1" rowspan="2"></td><td colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>products[].media.images.url</b> </td><td colspan="1"></td><td colspan="1"></td><td colspan="1">Ссылка на полноразмерное изображение. </td></tr>
<tr><td colspan="1"><b>products[].media.images.thumbnail</b> </td><td colspan="1"></td><td colspan="1"></td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].manufacturer.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор компании- производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].manufacturer.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование компании- производителя. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media</b> </td><td colspan="1"></td><td colspan="1"></td><td colspan="1">Список ссылок на медиафайлы с описанием товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>manufacturer_codes[].media.images</b> </td><td colspan="1" rowspan="2"></td><td colspan="1" rowspan="2"></td><td colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
</table>



|**manufacturer\_codes[].media.images.url** |||Ссылка на полноразмерное изображение. |
| - | :- | :- | :- |
|**manufacturer\_codes[].media.images.thumbnail** |||Ссылка на миниатюру изображения. |
|**stores[]** |array |да |<p>Список складов, на которых доступен данный товар. </p><p>Ключом является идентификатор точки выдачи. </p>|
|**stores[].address** |string |да |Адрес. |
|**delivery[]** |array |да |Способы доставки. |
|**delivery[].id** |string |да |Идентификатор способа доставки. |
|**delivery[].name** |string |да |Название способа доставки. |
|**delivery[].store** |object |нет |Склад на который будет доставлен товар для самовывоза. |
|**delivery[].store.id** |string |да |Идентификатор склада. |
|**delivery[].store.address** |string |да |Адрес склада. |
|**delivery[].store.phone** |string |нет |Телефон склада. |
|**delivery[].store.coordinates** |array |нет |<p>Координаты. </p><p>coordinates[0] - широта </p><p>coordinates[0] - долгота </p>|
|**delivery[].offers[<offer\_id>].time** |array |нет |Информация о времени доставки. |



|**delivery[].offers[<offer\_id>].time.min** |integer |да |<p>Предполагаемое минимальное время доставки в формате unixtime. </p><p>Расчёт времени на данный момент находится в процессе реализации, параметр возвращается для упрощения интеграций предполагающих его использование. </p>|
| - | - | - | :- |

**Удаление корзин** 

DELETE /carts DELETE /carts/{cart\_id} **Параметры** 



<table><tr><th colspan="1"><b>Наименование</b> </th><th colspan="1"><b>Тип</b> </th><th colspan="1"><b>Обязателен</b> </th><th colspan="1"><b>Описание</b> </th></tr>
<tr><td colspan="1"><b>become</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Идентификатор пользователя, для которого нужно создать заказ. </td></tr>
<tr><td colspan="1"><b>cart_id</b> </td><td colspan="1">string </td><td colspan="1" rowspan="2"><p>Обязателен как минимум один из параметров. </p><p>Если указаны оба, то поиск корзины будет произведен и по cart_id, и по меткам. </p></td><td colspan="1">Идентификатор корзины. </td></tr>
<tr><td colspan="1"><b>labels</b> </td><td colspan="1">object </td><td colspan="1">Метки корзины.</td></tr>
</table>

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| :-: | - | - | - |
|**cart** |array |да |Описание корзины. |



<table><tr><th colspan="1"><b>cart.id</b> </th><th colspan="1">string </th><th colspan="1">да </th><th colspan="1">Идентификатор корзины. </th></tr>
<tr><td colspan="1" rowspan="2"><b>cart.labels</b> </td><td colspan="1" rowspan="2">object </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom">Метки корзины.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>items[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Список позиций. </td></tr>
<tr><td colspan="1"><b>items[].offer_id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор предложения. </td></tr>
</table>

**Заказ товара** 

**Заказ товара по идентификатору предложения** 

POST /orders/offers/{offer\_id} **Параметры в URL** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**offer\_id** |string |да |Идентификатор предложения. |

**Параметры** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**offer\_id** |string |да |Идентификатор предложения. |
|**quantity** |int |да |Необходимое количество товара. |
|**price** |float |нет |<p>Цена товара. </p><p>Если указано, то в случае наличия разницы с текущей ценой будет возвращена ошибка. </p><p>Если не указано, то товар будет заказан по текущей цене. </p>|



|**delivery[id]** |string |нет |<p>Идентификатор способа доставки. </p><p>Возможные способы доставки можно получить при помощи метода получения информации о предложении. </p><p>Если не указан, то будет использован способ доставки по умолчанию. </p>|
| - | - | - | - |
|**become** |string |нет |Идентификатор пользователя, для которого нужно создать заказ. |

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**orders[]** |array |да |<p>Массив созданных заказов. </p><p>Ключом массива является идентификатор заказа (string). </p>|
|**orders[].delivery** |object |да |Способ доставки. |
|**orders[].delivery.id** |string |да |Идентификатор способа доставки. |
|**orders[].delivery.name** |string |да |Наименование способа доставки. |
|**orders[].delivery.price** |float |нет |Стоимость доставки. |
|**items[]** |array |да |Список заказанной позиции. |
|**items[].id** |string |да |Уникальный идентификатор позиции заказа. |
|**items[].order** |object |да |Параметры заказа. |



|**items[].order.id** |string |да |Уникальный идентификатор заказа. |
| - | - | - | :- |
|**items[].offer\_id** |string |да |Идентификатор предложения. |
|**items[].quantity** |int |да |Количество единиц товара. |
|**items[].price** |float |да |Цена единицы товара. |
|**offers[]** |array |да |Список предложений. |
|**offers[].store\_id** |string |да |Идентификатор склада. |
|**offers[].product\_id** |string |да |Идентификатор артикула поставщика. |
|**offers[].quantity** |integer |да |Доступное количество товара. |
|**offers[].price** |float |да |Стоимость товара. |
|**products[]** |array |да |Массив артикулов поставщика. |
|**products[].name** |string |да |Наименование товара. |
|**products[].name.id** |string |да |Идентификатор наименования товара. |
|**products[].name.name** |string |да |Наименование товара. |
|**products[].condition** |string |да |Состояние товара. |
|**products[].comment** |string |нет |Комментарий поставщика. |



|**products[].manufacturer\_code** |string |нет |Идентификатор артикула производителя. |
| - | - | - | :- |
|**manufacturer\_codes[]** |array |да |Массив артикулов производителя. |
|**manufacturer\_codes[].code** |string |да |Артикул производителя. |
|**manufacturer\_codes[].manufacturer** |object |да |Производитель товара. |
|**manufacturer\_codes[].manufacturer.id** |string |да |Идентификатор производителя. |
|**manufacturer\_codes[].manufacturer.name** |string |да |Наименование производителя. |
|**manufacturer\_codes[].name** |object |да |Наименование товара. |
|**manufacturer\_codes[].name.id** |string |да |Идентификатор наименования товара. |
|**manufacturer\_codes[].name.name** |string |да |Наименование товара. |
|**manufacturer\_codes[].media** |object |нет |Медиа-файлы. |
|**manufacturer\_codes[].media.images[]** |array |нет |Изображения товара. |
|**manufacturer\_codes[].media.images[].url** |string |да |Адрес полноразмерного изображения. |
|**manufacturer\_codes[].media.images[].thumbnail** |string |да |Адрес миниатюры изображения. |
|**stores[]** |array |да |<p>Массив складов. </p><p>Ключом является идентификатор склада. </p>|



|**stores[].name** |string |да |Наименование склада. |
| - | - | - | :- |
|**stores[].address** |string |нет |Адрес склада. |
|**stores[].phone** |string |нет |Телефон склада. |
|**stores[].coordinates[]** |array |нет |Координаты склада в виде массива [широта, долгота]. |

**Предварительный просмотр заказа товара по идентификатору предложения** 

POST /orders/offers/{offer\_id}/preview **Параметры в URL** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**offer\_id** |string |да |Идентификатор предложения. |

**Параметры** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**offer\_id** |string |да |Идентификатор предложения. |
|**quantity** |int |да |Необходимое количество товара. |
|**price** |float |нет |<p>Цена товара. </p><p>Если указано, то в случае наличия разницы с текущей ценой будет возвращена ошибка. </p><p>Если не указано, то товар будет заказан по текущей цене. </p>|



|**delivery[id]** |string |нет |<p>Идентификатор способа доставки. </p><p>Возможные способы доставки можно получить при помощи метода получения информации о предложении. </p><p>Если не указан, то будет использован способ доставки по умолчанию. </p>|
| - | - | - | - |
|**become** |string |нет |Идентификатор пользователя, для которого нужно создать заказ. |

**Формат ответа** 

Ответ аналогичен методу "Заказ товара по идентификатору предложения". 

**Заказ товаров из корзины** 

POST /orders/carts **Параметры** 



<table><tr><th colspan="1"><b>Наименование</b> </th><th colspan="1"><b>Тип</b> </th><th colspan="1"><b>Обязателен</b> </th><th colspan="1"><b>Описание</b> </th></tr>
<tr><td colspan="1"><b>cart_id</b> </td><td colspan="1">string </td><td colspan="1" rowspan="2" valign="top"><p>Обязателен как минимум один из параметров. </p><p>Если указаны оба, то поиск корзины будет произведен и по cart_id, и по меткам. </p></td><td colspan="1">Идентификатор корзины. </td></tr>
<tr><td colspan="1"><b>labels</b> </td><td colspan="1">object </td><td colspan="1">Метки корзины.</td></tr>
<tr><td colspan="1" rowspan="2"><b>delivery[id]</b> </td><td colspan="1" rowspan="2">string </td><td colspan="1" rowspan="2">нет </td><td colspan="1" valign="bottom"><p>Идентификатор способа доставки. </p><p>Возможные способы доставки можно получить при помощи метода получения информации о предложении. </p></td></tr>
<tr><td colspan="1" valign="bottom">Если не указан, то будет использован способ доставки по умолчанию. </td></tr>
</table>



|**offer\_ids[]** |array |нет |<p>Заказ только указанных предложений. </p><p>Пример (application/x-www-form- urlencoded): offer\_ids[]=a&offer\_ids[]=b. </p>|
| - | - | - | - |
|**become** |string |нет |Идентификатор пользователя, для которого нужно создать заказ. |

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**orders[]** |array |да |<p>Массив созданных заказов. </p><p>Ключом массива является идентификатор заказа (string). </p>|
|**orders[].delivery** |object |да |Способ доставки. |
|**orders[].delivery.id** |string |да |Идентификатор способа доставки. |
|**orders[].delivery.name** |string |да |Наименование способа доставки. |
|**orders[].delivery.price** |float |нет |Стоимость доставки. |
|**items[].quantity** |int |да |Количество единиц товара. |
|**items[].price** |float |да |Цена единицы товара. |
|**offers[]** |array |да |Список предложений. |
|**offers[].store\_id** |string |да |Идентификатор склада. |
|**offers[].product\_id** |string |да |Идентификатор артикула поставщика. |



|**offers[].quantity** |integer |да |Доступное количество товара. |
| - | - | - | - |
|**offers[].price** |float |да |Стоимость товара. |
|**products[]** |array |да |Массив артикулов поставщика. |
|**products[].name** |string |да |Наименование товара. |
|**products[].name.id** |string |да |Идентификатор наименования товара. |
|**products[].name.name** |string |да |Наименование товара. |
|**products[].condition** |string |да |Состояние товара. |
|**products[].comment** |string |нет |Комментарий поставщика. |
|**products[].manufacturer\_code** |string |нет |Идентификатор артикула производителя. |
|**manufacturer\_codes[]** |array |да |Массив артикулов производителя. |
|**manufacturer\_codes[].code** |string |да |Артикул производителя. |
|**manufacturer\_codes[].manufacturer** |object |да |Производитель товара. |
|**manufacturer\_codes[].manufacturer.id** |string |да |Идентификатор производителя. |
|**manufacturer\_codes[].manufacturer.name** |string |да |Наименование производителя. |
|**manufacturer\_codes[].name** |object |да |Наименование товара. |



|**manufacturer\_codes[].name.id** |string |да |Идентификатор наименования товара. |
| - | - | - | :- |
|**manufacturer\_codes[].name.name** |string |да |Наименование товара. |
|**manufacturer\_codes[].media** |object |нет |Медиа-файлы. |
|**manufacturer\_codes[].media.images[]** |array |нет |Изображения товара. |
|**manufacturer\_codes[].media.images[].url** |string |да |Адрес полноразмерного изображения. |
|**manufacturer\_codes[].media.images[].thumbnail** |string |да |Адрес миниатюры изображения. |
|**stores[]** |array |да |<p>Массив складов. </p><p>Ключом является идентификатор склада. </p>|
|**stores[].name** |string |да |Наименование склада. |
|**stores[].address** |string |нет |Адрес склада. |
|**stores[].phone** |string |нет |Телефон склада. |
|**stores[].coordinates[]** |array |нет |Координаты склада в виде массива [широта, долгота]. |

**Предварительный просмотр заказа товаров из корзины** 

POST /orders/carts/preview **Параметры** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**cart\_id** |string ||Идентификатор корзины. |



<table><tr><th colspan="1"><b>labels</b> </th><th colspan="1">object </th><th colspan="1" valign="top"><p>Обязателен как минимум один из параметров. </p><p>Если указаны оба, то поиск корзины будет произведен и по cart_id, и по меткам. </p></th><th colspan="1">Метки корзины.</th></tr>
<tr><td colspan="1" rowspan="3"><b>delivery[id]</b> </td><td colspan="1" rowspan="3">string </td><td colspan="1" rowspan="3">нет </td><td colspan="1" valign="bottom"><p>Идентификатор способа доставки. </p><p>Возможные способы доставки можно получить при помощи метода получения информации о предложении. </p></td></tr>
<tr><td colspan="1" valign="bottom">Если не указан, то будет использован способ доставки по умолчанию. </td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>offer_ids[]</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1"><p>Заказ только указанных предложений. </p><p>Пример (application/x-www-form- urlencoded): offer_ids[]=a&offer_ids[]=b. </p></td></tr>
<tr><td colspan="1"><b>become</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Идентификатор пользователя, для которого нужно создать заказ. </td></tr>
</table>

**Формат ответа** 

Ответ аналогичен методу "Заказ товаров из корзины". 

**Получение списка заказанных товаров** 

GET /orders/items **Параметры** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**date\_start** |datetime |да |Минимальная дата создания заказа. |
|**date\_end** |datetime |да |Максимальная дата создания заказа. |
|**become** |string |нет |Идентификатор пользователя создавшего заказы. |

**Формат ответа** 



<table><tr><th colspan="1"><b>Наименование поля</b> </th><th colspan="1"><b>Тип</b> </th><th colspan="1"><b>Обязательно</b> </th><th colspan="1"><b>Описание</b> </th></tr>
<tr><td colspan="1"><b>items[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Список заказанных позиций. </td></tr>
<tr><td colspan="1"><b>items[].order_id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор заказа. </td></tr>
<tr><td colspan="1"><b>items[].quantity</b> </td><td colspan="1">int </td><td colspan="1">да </td><td colspan="1">Количество единиц товара. </td></tr>
<tr><td colspan="1"><b>items[].price</b> </td><td colspan="1">float </td><td colspan="1">да </td><td colspan="1">Цена единицы товара. </td></tr>
<tr><td colspan="1"><b>items[].product_id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Артикул. </td></tr>
<tr><td colspan="1"><b>items[].created_at</b> </td><td colspan="1">datetime </td><td colspan="1">да </td><td colspan="1">Дата создания заказа. </td></tr>
<tr><td colspan="1"><b>items[].delivery</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Информация о доставке. </td></tr>
<tr><td colspan="1"><b>items[].delivery.expected_at</b> </td><td colspan="1">date|datetime </td><td colspan="1">нет </td><td colspan="1">Ориентировочная дата, до которой товар должен быть доставлен. </td></tr>
<tr><td colspan="1"><b>items[].state</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Состояние заказа. </td></tr>
<tr><td colspan="1" rowspan="2"><b>items[].state.name</b> </td><td colspan="1" rowspan="2">string </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom">Наименование [статуса заказа.](https://wiki.euroauto.ru/pages/viewpage.action?pageId=65507823#id-%D0%A1%D0%BE%D1%81%D1%82%D0%BE%D1%8F%D0%BD%D0%B8%D0%B5%D0%B7%D0%B0%D0%BA%D0%B0%D0%B7%D0%B0-%D0%A1%D1%82%D0%B0%D1%82%D1%83%D1%81%D1%8B) </td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1" rowspan="2"><b>items[].state.attributes</b> </td><td colspan="1" rowspan="2">array </td><td colspan="1" rowspan="2">нет </td><td colspan="1" valign="bottom">[Атрибуты статусов.](https://wiki.euroauto.ru/pages/viewpage.action?pageId=65507823#id-%D0%A1%D0%BE%D1%81%D1%82%D0%BE%D1%8F%D0%BD%D0%B8%D0%B5%D0%B7%D0%B0%D0%BA%D0%B0%D0%B7%D0%B0-%D0%90%D1%82%D1%80%D0%B8%D0%B1%D1%83%D1%82%D1%8B%D1%81%D1%82%D0%B0%D1%82%D1%83%D1%81%D0%BE%D0%B2)</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>products[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Список артикулов. </td></tr>
<tr><td colspan="1"><b>products[].name</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Описание наименования товара. </td></tr>
<tr><td colspan="1"><b>products[].name.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор наименования товара. </td></tr>
<tr><td colspan="1"><b>products[].name.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1"><b>products[].condition</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Состояние товара. </td></tr>
<tr><td colspan="1"><b>products[].comment</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Комментарий поставщика. </td></tr>
</table>




|**products[].manufacturer\_code** |string |нет |Идентификатор из manufacturer\_codes[] |
| - | - | - | :- |
|**products[].supplier\_code** |string |нет |<p>Артикул поставщика. </p><p>Может быть указан например в документации к заказу. </p>|
|**manufacturer\_codes[]** |array |да |Список артикулов производителей. |
|**manufacturer\_codes[].code** |string |да |Артикул производителя. |
|**manufacturer\_codes[].manufacturer** |object |да |Описание компании- производителя. |
|**manufacturer\_codes[].manufacturer.id** |string |да |Идентификатор компании- производителя. |
|**manufacturer\_codes[].manufacturer.name** |string |да |Наименование компании- производителя. |
|**manufacturer\_codes[].media** |object |нет |Список медиа- файлов. |
|**manufacturer\_codes[].media.images[]** |array |нет |Список изображений товара. |
|**manufacturer\_codes[].media.images[].url** |string |да |Ссылка на полноразмерное изображение. |
|**manufacturer\_codes[].media.images[].thumbnail** |string |да |Ссылка на миниатюру. |

**Отмена заказа** 

DELETE /orders/items/{item\_id} 

Заказ будет отменен только в случае наличия такой возможности (в основном зависит от статуса).  

**Параметры в URL** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**item\_id** |string |да |Идентификатор позиции заказа. |
|**become** |string |нет |Идентификатор пользователя создавшего заказ. |

**Построение каталога поиска по марке/модели** 

**Получение брендов-производителей транспортных средств** 

GET /vehicles/manufacturers **Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**manufacturers[].id** |string |да |Идентификатор производителя. |
|**manufacturers[].name** |string |да |Наименование производителя. |
|**manufacturers[].country** |object |нет |Описание страны. |
|**manufacturers[].country.name** |string |нет |Наименование страны. |
|**menufacturers[].models** |object |нет |Информация о моделях транспортных средств. |
|**manufacturers[].models.types** |array |да |<p>Список типов моделей. cars - легковые </p><p>trucks - грузовые/автобусы moto - мототехника </p>|

**Пример ответа** 

{ 

`    `"data": { 

`        `"manufacturers": [ 

`            `{ 

`                `"id": "35", 

`                `"name": "Acura", 

`                `"country": { 

`                    `"name": "Япония"                 }, 

`                `"models": { 

`                    `"types": [ 

`                        `"car" 

`                    `] 

`                `} 

`            `}, 

`            `{ 

`                `"id": "59", 

`                `"name": "Alfa Romeo",                 "country": { 

`                    `"name": "Италия"                 }, 

`                `"models": { 

`                    `"types": [ 

`                        `"car" 

`                    `] 

`                `} 

`            `} 

} 

} 

**Получение моделей транспортных средств** 

GET /vehicles/manufacturers/{manufacturer\_id}/models 

GET /vehicles/manufacturers/{manufacturer\_id}/models/{type} **Параметры в URL** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**manufacturer\_id** |string |да |Идентификатор производителя. |
|**type** |string |нет |<p>Тип транспортного средства. </p><p>car - легковые </p><p>truck - грузовые/прицепы/автобусы moto - мототехника </p>|

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**models[].id** |string |да |Идентификатор производителя. |



|**models[].type** |string |да |<p>Типа транспортного средства. </p><p>car - легковые </p><p>truck - грузовые/прицепы/автобусы moto - мототехника </p>|
| - | - | - | - |
|**models[].name** |string |да |Наименование производителя. |
|**models[].manufacturer** |object |да |Описание страны. |
|**models[].manufacturer.id** |string |да ||
|**models[].manufacturer.name** |string |да |Наименование страны. |
|**models[].years** |array |нет |<p>0 - дата начала выпуска модели </p><p>1 - дата окончания выпуска модели </p>|
|**models[].media** |object |нет |Список медиа-файлов. |
|**models[].media.images[]** |array |да |Список изображений модели. |
|**models[].media.images[].url** |string |да |URL изображения. |

**Получение категорий товаров по модели транспортного средства** 

GET /products/categories/vehicles/models/{model\_id} **Параметры в URL** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**model\_id** |string |да |Идентификатор модели транспортного средства. |

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**categories[]** |array |да |Список категорий. |
|**categories[].id** |string |да |Идентификатор категории. |
|**categories[].name** |string |да |Наименование категории. |
|**categories[].offers** |object |да |Информация о предложениях товаров данной категории. |
|**categories[].offers.types** |array |да |Типы предложений (new, used). |



|**categories[].searchable** |boolean (true, false) |да |Возможен ли поиск по данной категории. |
| - | :- | - | :- |
|**categories[].parent** |object |нет |Категория, к которой принадлежит данная подкатегория. |
|**categories[].parent.id** |string |нет |Идентификатор категории, к которой принадлежит данная подкатегория. |

**Получение товаров в наличии по модели и наименованию товара** 

GET /offers/vehicles/models/{model\_id}/{type} **Параметры в URL** 



|**Наименование** |**Описание** |
| - | - |
|**model\_id** |Идентификатор модели транспортного средства. |
|**type** |<p>Тип товара. Возможные значения: </p><p>- new — новые товары; </p><p>- used — товары бывшие в употреблении. </p>|

**Параметры** 



|**Наименование** |**Тип** |**Обязателен** |**Описание** |
| - | - | - | - |
|**category\_id** |string |да |Идентификатор категории товара. |
|**from** |string |нет |Возвращать строки из массива offers после указанного offer\_id. |
|**store\_id[]** |string[] |нет |Массив идентификаторов складов. |



|**delivery\_id[]** |string[] |нет |Массив идентификаторов способов доставки. |
| - | - | - | :- |
|**limit** |integer |нет |<p>Ограничение возвращенных строк из массива offers. </p><p>По умолчанию: 30. </p><p>Максимальное значение: 101. </p>|

**Формат ответа** 



|**Наименование поля** |**Тип** |**Обязательно** |**Описание** |
| - | - | - | - |
|**manufacturer\_codes[]** |array |да |<p>Список найденный артикулов производителей. </p><p>Возвращаются в виде ключ-значение. </p>|
|**manufacturer\_codes[].code** |string |да |Артикул производителя. |
|**manufacturer\_codes[].manufacturer** |object |да |Описание компании- производителя. |
|**manufacturer\_codes[].manufacturer.id** |string |да |Идентификатор компании- производителя. |
|**manufacturer\_codes[].manufacturer.name** |string |да |Наименование компании- производителя. |
|**manufacturer\_codes[].media** |object |нет |Список ссылок на медиафайлы с описанием товара. |



<table><tr><th colspan="1" rowspan="2"><b>manufacturer_codes[].media.images</b> </th><th colspan="1" rowspan="2">array </th><th colspan="1" rowspan="2">да </th><th colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></th></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображения. </td></tr>
<tr><td colspan="1"><b>manufacturer_codes[].media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>products[]</b> </td><td colspan="1">array </td><td colspan="1">да </td><td colspan="1">Артикулы поставщика. </td></tr>
<tr><td colspan="1"><b>products[].name</b> </td><td colspan="1">object </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1"><b>products[].name.id</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Идентификатор наименования товара. </td></tr>
<tr><td colspan="1"><b>products[].name.name</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Наименование товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>products[].condition</b> </td><td colspan="1" rowspan="2">string </td><td colspan="1" rowspan="2">да </td><td colspan="1" valign="bottom">Состояние товара.</td></tr>
<tr><td colspan="1"></td></tr>
<tr><td colspan="1"><b>products[].manufacturer_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1">Ключ описания товара производителя в manufacturer_codes[]. </td></tr>
<tr><td colspan="1"><b>products[].supplier_code</b> </td><td colspan="1">string </td><td colspan="1">нет </td><td colspan="1"><p>Артикул поставщика. </p><p>Может быть указан например в документации к заказу. </p></td></tr>
<tr><td colspan="1"><b>products[].comment</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Комментарий к товару. </td></tr>
</table>



<table><tr><th colspan="1" rowspan="3"><b>products[].attributes</b> </th><th colspan="1" rowspan="3">object </th><th colspan="1" rowspan="3">нет </th><th colspan="1" valign="bottom">Атрибуты товара. </th></tr>
<tr><td colspan="1" valign="bottom">В результате данного метода возвращается сокращенный набор атрибутов, полный список доступен в полной информации </td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>products[].media</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Список ссылок на медиафайлы с описанием товара. </td></tr>
<tr><td colspan="1" rowspan="2"><b>products[].media.images[]</b> </td><td colspan="1" rowspan="2">array </td><td colspan="1" rowspan="2">нет </td><td colspan="1" valign="bottom"><p>Список ссылок на изображения товара. </p><p>В результате данного метода возвращается только одна ссылка на фото, полный список доступен в полной информации </p></td></tr>
<tr><td colspan="1" valign="top">о товаре.  </td></tr>
<tr><td colspan="1"><b>products[].media.images[].url</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на полноразмерное изображение. </td></tr>
<tr><td colspan="1"><b>products[].media.images[].thumbnail</b> </td><td colspan="1">string </td><td colspan="1">да </td><td colspan="1">Ссылка на миниатюру изображения. </td></tr>
<tr><td colspan="1"><b>products[].bundle</b> </td><td colspan="1">object </td><td colspan="1">нет </td><td colspan="1">Информация о принадлежности товара к комплекту. </td></tr>
<tr><td colspan="1"><b>products[].bundle.contains</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список идентификаторов товаров, которые содержит комплект. </td></tr>
<tr><td colspan="1"><b>products[].bundle.contained_in</b> </td><td colspan="1">array </td><td colspan="1">нет </td><td colspan="1">Список идентификаторов товаров-комплектов, которые содержат данный товар. </td></tr>
</table>



|**products[].bundle.split** |boolean (true, false) |да |<p>true - позицию комплекта можно приобрести отдельно </p><p>false - можно приобрести только комплект целиком </p>|
| - | :- | - | :- |
|**offers[]** |array |да |Список предложений. |
|**offers[].product\_id** |string |да |Артикул поставщика (ключ в products). |
|**offers[].quantity** |integer |да |Количество товара доступное для заказа. |
|**offers[].price** |float |да |Цена. |
|**offers[].store** |string |да |Ключ описания склада в stores[]. |
|**offers[].labels** |object |нет |<p>Метки присвоенные предложению поставщиком. </p><p>Здесь могут возвращаться например: </p><p>￿  название </p><p>акции на товар; особенности заказа товара (оплата только за наличный расчет). </p><p>￿ </p>|



|**stores[]** |array |да |<p>Список складов, на которых доступен данный товар. </p><p>Ключом является идентификатор точки выдачи. </p>|
| - | - | - | :- |
|**stores[].address** |string |да |Адрес. |

