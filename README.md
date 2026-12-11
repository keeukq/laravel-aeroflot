# Аэрофлот — самолётный парк (ЛР5, Laravel 12)

Учебный проект, вариант 12. Главная сущность — самолёт (фото, марка, модель, бортовой номер, крейсерская скорость и др.).
В многопользовательском каталоге карточки самолётов принадлежат зарегистрированным пользователям.

## Что использовано

- Laravel 12, Laravel Breeze, SQLite, Eloquent и Soft Deletes
- Политика `PlanePolicy`, проверки через Gate в контроллере и шаблонах, проверки через события модели
- Resource-контроллер `PlaneController` и маршруты `Route::resource` в `routes/web.php`
- Blade: общий шаблон `layouts/app`, страницы `planes/*`, одна форма `_form` для создания и редактирования
- Валидация: HTML5 + Bootstrap (на клиенте) и `validate()` с правилами в контроллере (на сервере)
- Загрузка фото в `storage/app/public/planes` с уменьшением до 800 px (PHP GD)
- Laravel Mix: сборка Bootstrap 5, jQuery и SCSS из `resources/` в `public/`

## Запуск

Нужны PHP 8.2+ (с расширениями gd и sqlite), Composer и Node.js.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan storage:link
npm install
npm run build
php artisan serve
```

Сайт откроется на http://127.0.0.1:8000

Для разработки (пересборка стилей и скриптов при изменении файлов) в отдельной вкладке терминала: `npm run watch`.

## Лабораторная №4

- `/register` и `/login` — регистрация и вход через Laravel Breeze.
- `/planes` — самолёты текущего пользователя. `/users` — список пользователей со ссылками по `username`.
- `/users/{username}/planes` — парк выбранного пользователя. Адрес `/users/id/{id}/planes` перенаправляет на ту же страницу.
- Авторизованный пользователь может добавлять самолёты, редактировать и мягко удалять свои. Администратор может также редактировать и мягко удалять чужие, видеть удалённые записи, восстанавливать их и удалять окончательно.
- В подробностях самолёта показан пользователь, который добавил карточку. У карточек из ЛР №3 показан владелец, назначенный при переносе данных.
- После мягкого удаления бортовой номер освобождается. Если его уже использует активная карточка, восстановление старой карточки с этим номером отклоняется.

На чистой базе зарегистрируй пользователя до запуска `php artisan db:seed`. Примеры будут привязаны к первому пользователю. На существующей базе `php artisan migrate` сохраняет карточки. Для назначения владельца ранее созданным карточкам можно выполнить в Tinker:

```php
$owner = App\Models\User::where('username', 'pilot')->firstOrFail();
App\Models\Plane::withTrashed()->whereNull('user_id')->update(['user_id' => $owner->id]);
```

Для назначения администратора после регистрации выполни в `php artisan tinker`:

```php
$admin = App\Models\User::where('username', 'fleet-admin')->firstOrFail();
$admin->forceFill(['is_admin' => true])->save();
```

Команда `php artisan users:list` показывает ID, имена, ники и роли всех аккаунтов из базы.

Проверки запускаются командой `php artisan test`.

## Лабораторная №5

- Комментарии хранятся в `plane_comments` со ссылками на самолёт и автора. Авторизованный пользователь может комментировать свою или чужую активную карточку.
- На странице «Пользователи» можно добавить человека в друзья или прекратить дружбу. Событие `FriendshipAdded` запускает обработчик `CreateReciprocalFriendship`, который создаёт обратную строку в `friendships`. Обе записи добавляются одной транзакцией.
- В «Ленте друзей» видны активные карточки друзей, от новых к старым. Комментарии друзей выделяются меткой «Друг».
- Для отдельного показа запусти эту версию командой `SESSION_COOKIE=aeroflot_lab5_session php artisan serve --port=8005`.

## Структура

| Путь | Что там |
|---|---|
| `database/migrations/*_create_planes_table.php` | таблица `planes` |
| `app/Models/Plane.php`, `app/Models/User.php` | модели, владельцы и события Eloquent |
| `app/Policies/PlanePolicy.php` | права владельца и администратора |
| `routes/auth.php` | вход, регистрация и выход |
| `database/seeders/PlaneSeeder.php` | 5 самолётов + картинки из `database/seeders/images` |
| `app/Http/Controllers/PlaneController.php` | CRUD, валидация, загрузка фото |
| `resources/views/` | шаблоны Blade |
| `resources/js/app.js`, `resources/scss/app.scss` | исходники фронтенда |
| `webpack.mix.js` | настройка Laravel Mix |

Автор: Максименко Н. А. 
