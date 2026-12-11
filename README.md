# Города Португалии · ЛР №6

## Запуск на Windows

Нужны PHP 8.3 или новее, Composer 2 и Node.js 22 или 24 LTS. Включите `pdo_sqlite`, `sqlite3`, `gd`, `mbstring`, `fileinfo`, `openssl`, `sodium` в `php.ini`. Для фото установите `upload_max_filesize=5M` и `post_max_size=8M`.

Распакуйте архив и выполните в PowerShell рядом с `artisan`.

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

Откройте [http://127.0.0.1:8000](http://127.0.0.1:8000). Если `artisan serve` на Windows не видит кириллический путь, выполните `Set-Location public`, затем `php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`.

## Учебные аккаунты

- `ana@portugal.test` и `rui@portugal.test` — пользователи.
- `marta@portugal.test` — администратор.
- Пароль всех трёх аккаунтов — `PortugalDemo2026!`.

Для тестов после сборки выполните `php vendor/phpunit/phpunit/phpunit -c phpunit.xml`. Тесты используют отдельную SQLite-базу в памяти.

## Postman

Импортируйте `postman/Portugal.postman_collection.json`. Войдите как Ана, откройте «API-токен» и скопируйте только что созданный токен в локальное значение переменной `token`. Проверьте `base_url`. Токен показывается один раз и действует 30 дней.

Для POST города выберите фото в поле `image`. Подойдёт `storage/app/public/cities/lisbon.jpg`. Успешные POST обновляют ID для следующих PUT. Запросы 403 используют токен Аны и номера чужих записей из свежей базы.
