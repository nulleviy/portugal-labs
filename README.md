# Города Португалии · ЛР №6

## Первый запуск на Windows

Нужны PHP 8.3 или новее, Composer 2, Node.js 22 или 24 LTS и npm. В PHP включите `pdo_sqlite`, `sqlite3`, `gd`, `openssl`, `sodium`, `mbstring` и `fileinfo`. Для установки Composer подходят `zip` или внешний распаковщик. Проверьте конфигурацию командой `php --ini`. Для загрузки фото в PHP задайте `upload_max_filesize=5M` и `post_max_size=8M`.

Распакуйте архив в отдельную папку. Выполните в PowerShell рядом с файлом `artisan`.

```powershell
Copy-Item .env.example .env
if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
composer install
php artisan key:generate
php artisan migrate --seed
php artisan passport:keys
php artisan passport:client --personal --name='Города Португалии' --provider=users --no-interaction
php artisan storage:link
npm.cmd ci
npm.cmd run build
php artisan serve
```

Откройте [http://127.0.0.1:8000](http://127.0.0.1:8000). При обновлении существующей установки сохраните копии `.env`, базы и `storage/app/public`, затем выполните `php artisan migrate`. Для сдачи разных лабораторных используйте отдельные папки с отдельными базами.

Если `artisan serve` на Windows искажает путь с кириллицей, запустите сервер из `public`.

```powershell
Set-Location public
php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

## Учебные аккаунты

| Почта | Username | Роль |
|---|---|---|
| ana@portugal.test | ana | Пользователь |
| rui@portugal.test | rui | Пользователь |
| marta@portugal.test | marta | Администратор |

Пароль всех учебных аккаунтов — `PortugalDemo2026!`. Они создаются командой `php artisan migrate --seed` в локальном окружении. Для демонстрации назначения администратора откройте `php artisan tinker` и введите следующее.

```php
$user = App\Models\User::where('username', 'rui')->sole();
$user->is_admin = true;
$user->save();
```

Для возврата роли Руя выполните те же команды со значением `false`. Список городов по ID доступен по адресу `/users/id/2/cities` на новой демонстрационной базе. Реальный номер можно посмотреть через `User::where('username', 'rui')->value('id')` в Tinker.

## Проверка

Войдите как Ана, чтобы увидеть города Руя в ленте друзей и подсвеченный комментарий Руя у Лиссабона. На странице «Пользователи» можно добавить и удалить друга. Для проверки взаимности откройте «Друзья» под вторым аккаунтом.

```powershell
php artisan migrate:status
php artisan route:list --except-vendor
php vendor/phpunit/phpunit/phpunit -c phpunit.xml
```

Тесты используют SQLite в памяти. Сборку CSS и JavaScript нужно выполнить до тестов. Git-историю можно показать из клона репозитория командами `git log --oneline` и `git tag`. Архив содержит исходные файлы версии.

## API и Postman

При обновлении с ЛР №5 выполните `composer install`, `php artisan migrate`, затем две команды Passport из раздела запуска. Для существующей установки Passport используйте её ключи и клиента. Генерировать ключи для той же установки повторно не нужно.

1. Войдите как Ана на сайте и откройте «API-токен» → «Создать токен». Токен действует 30 дней и показывается один раз.
2. Импортируйте `postman/Portugal.postman_collection.json`. Проверьте `base_url` и вставьте токен в локальное значение переменной `token`.
3. Начните со списка городов. Для запроса «POST · Создать город» выберите файл в поле `image`. Подойдёт `storage/app/public/cities/lisbon.jpg` из проекта. Postman отправит `multipart/form-data`.
4. Запустите PUT города. Поля `name`, `summary` и `description` обязательны. JSON не содержит файла, поэтому сохраняется фото из предыдущего запроса. Для замены фото отправьте POST с `_method=PUT` и файлом в `form-data`. Настоящий PUT с JSON поддерживается напрямую.
5. Для комментария отправьте JSON с `city_id` и `text`. Для его обновления достаточно `text`. После успешного POST коллекция запоминает ID для PUT.
6. Откройте папку «Проверка ошибок». Запросы 403 рассчитаны на обычную учётную запись Аны, а ID чужих записей заданы для свежей демонстрационной базы. В запросах 401 авторизация отключена.

Оба списка и отдельные записи требуют `Authorization: Bearer ВАШ_ТОКЕН`. В JSON комментария поле `city` содержит связанный город. На каждом уровне `is_friend` показывает, является ли автор соответствующей записи другом владельца токена.
