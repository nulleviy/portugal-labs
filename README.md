# Города Португалии · ЛР №5

## Запуск на Windows

Установите Git, PHP 8.3 или новее, Composer 2 и Node.js 22 или 24 LTS. Проверьте команды `git --version`, `php -v`, `composer --version`, `node -v` и `npm.cmd -v`. После установки перезапустите VS Code, чтобы он увидел обновлённый PATH.

Распакуйте архив. Откройте в VS Code папку с файлом `artisan`, откройте встроенный терминал PowerShell и выполните по порядку:

```powershell
composer install
Copy-Item .env.example .env
if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
php artisan key:generate
php artisan migrate --seed
php artisan tinker --execute='$user = App\Models\User::where("username", "marta")->sole(); $user->is_admin = true; $user->save(); dump($user->is_admin);'
php artisan storage:link
npm.cmd ci
npm.cmd run build
php artisan serve
```

Откройте http://127.0.0.1:8000. В `.env` уже указан `DB_CONNECTION=sqlite`, а путь к базе по умолчанию — `database/database.sqlite`. В существующем проекте сохраните свой `.env` и файл базы данных. Для пересборки при изменениях запустите `npm.cmd run watch` во втором терминале.

- Если PHP не видит драйвер SQLite или GD, выполните `php --ini` и проверьте, что в активном `php.ini` указано `extension_dir = "ext"`, а `extension=pdo_sqlite`, `extension=sqlite3` и `extension=gd` раскомментированы. Composer также использует `openssl`; PHP нужен `mbstring`, `fileinfo` и включённые по умолчанию XML-модули.
- Если фото не загружается при размере меньше 5 МБ, проверьте `upload_max_filesize` и `post_max_size` в `php.ini`. Подойдут `5M` и `8M`. Перезапустите сервер после изменения.
- Если нет стилей, повторите `npm.cmd ci` и `npm.cmd run build`. Если нет фото, проверьте ссылку `public/storage` через `php artisan storage:link`.
- Если порт занят, остановите другой локальный сервер или запустите `php artisan serve --port=8001`, откройте указанный порт и обновите его в `APP_URL`, если нужно.


- Если на Windows путь содержит кириллицу и php artisan serve показывает ошибку с искажённым путём, запустите тот же локальный сервер из папки public:

    ```powershell
    Set-Location public
    php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
    ```

    Для остальных команд вернитесь к папке с artisan командой Set-Location ..

## Команды для защиты

```powershell
php artisan migrate:status
php artisan route:list --except-vendor
php vendor/phpunit/phpunit/phpunit -c phpunit.xml
php artisan tinker
git log --oneline
git tag
npm.cmd run build
npm.cmd run watch
```

Запускайте Git-команды из исходного репозитория. ZIP, созданный `git archive`, содержит снимок файлов. Если нужна история на другом компьютере, клонируйте репозиторий или файл Git bundle из комплекта командой `git clone -b main путь-к-файлу.bundle Portugal`, затем переключитесь на нужный тег. Войдите под ana@portugal.test, rui@portugal.test или marta@portugal.test. Учебный пароль у всех трёх — `PortugalDemo2026!`. Команда Tinker назначает Марту администратором. Пользуйтесь этими аккаунтами для локальной демонстрации. Подробности в `ЗАЩИТА_ЛР5.md`. В комплекте есть `ЗАЩИТА.md` для ЛР №3 и `ЗАЩИТА_ЛР4.md` для ЛР №4. Для этих версий откройте тег `lab3` или `lab4` в отдельной копии со своей базой.
