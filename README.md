# REST API «Управление документацией на предприятии»

Реализация курсового проекта на PHP 8.1+, Yii2 и MariaDB.

## Состав
- `config/` — конфигурация Yii2 и маршрутизация API;
- `controllers/` — REST-контроллеры;
- `models/` — ActiveRecord-модели и валидация;
- `migrations/` — миграция структуры БД;
- `web/` — точка входа и каталог загружаемых файлов;
- `database/schema.sql` — SQL-структура БД;
- `postman/` — коллекция проверочных запросов;
- `docs/` — руководство администратора и пояснительная записка.

## Развёртывание на Windows (OpenServer) или Linux
1. Установить PHP 8.1 или новее, MariaDB и Composer.
2. В корне проекта выполнить `composer install`.
3. Создать БД `documentation_api` в MariaDB.
4. Скопировать `config/db-local.php.example` в `config/db-local.php` и указать параметры подключения.
5. Выполнить `php yii migrate --migrationPath=@app/migrations`.
6. Создать каталог `web/assets/upload` и дать PHP право записи.
7. Настроить DocumentRoot веб-сервера на каталог `web`.
8. Проверить `/api/health`.

## Создание администратора
После миграции выполните SQL из `database/create_admin.sql`, предварительно заменив хеш пароля на результат:
`php -r "echo Yii\\Base\\Security::generatePasswordHash('Admin123');"`
Для простоты можно зарегистрировать пользователя через API, а затем изменить его роль SQL-запросом:
`UPDATE user SET role='admin' WHERE email='admin@example.org';`

## Важные ограничения
- API не содержит готовой графической панели: управление выполняется HTTP-запросами, как предусмотрено ТЗ.
- Перед эксплуатацией необходимо включить HTTPS, указать доверенные домены в `config/params.php` в массиве `allowedOrigins` и настроить резервное копирование БД и файлов.
- Максимальный размер файла — 10 МБ; разрешены PDF, DOC, DOCX и TXT.
