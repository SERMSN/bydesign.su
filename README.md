# bydesign

Портфолио UX/UI, AI-дизайна и видео. Тёплая тёмная/светлая тема, MySQL, Slim 4 и Twig.
Концепт — **«Тёплый сигнал»**: charcoal + coral + cream.

## Статус: этап 4

Готово:

- Docker Compose: Nginx + PHP-FPM + MySQL 8.4, healthcheck, автозапуск миграций и seed.
- Slim 4, Twig 3, PDO без ORM.
- Схема БД: работы, категории many-to-many, изображения, профиль, админ.
- Публичная главная: hero, бегущая строка, фильтр категорий, сетка работ,
  «обо мне», услуги, контактный CTA, футер.
- **Мгновенный фильтр без перезагрузки:** History API, `popstate`, `aria-current`,
  live-счётчик «Показано N из M», пустое состояние.
- **No-JS fallback:** сервер сразу скрывает неподходящие карточки, ссылки фильтра работают.
- **Модалка кейса:** `<dialog>`, focus trap, Escape/backdrop, блокировка скролла,
  возврат фокуса, deep-link `?work={slug}`.
- **Карусель:** стрелки, миниатюры, счётчик, клавиатура, свайп, видео-MP4 первым
  слайдом, постер. Демо-слайды на CSS, пока в работе нет загруженных изображений.
- **JSON API** `/api/works/{slug}` для модалки и галереи.
- Страница работы `/work/{slug}` как no-JS/SEO fallback.
- **Админка:** вход по паролю, CSRF, rate limit, дашборд, CRUD работ
  с мультикатегориями, загрузка обложки и галереи (GD → WebP), MP4-загрузка
  или URL, FFmpeg faststart/постер/длительность, управление категориями и профилем.
- **Медиа:** `storage/media` (named volume), отдача через Nginx `/media/`.
- **Пример контента:** 15 работ, включая 5 видео-артов (Bitter Honey, Cookie Recipe,
  Миссия Марс, Романтическая история, Вязаный городок) и 4 дизайн-кейса
  (кондитерская, Soft Drime, фитнес-клуб, лендинг на Tilda для Telegram-бота).
  Медиа работ лежит в `database/seed/media` и переносится при развёртывании.
- Тёмная/светлая тема: системная по умолчанию, выбор сохраняется в `localStorage`.
- Самохостинг Manrope + Inter, без Google Fonts в рантайме.
- Адаптив, мобильное меню, focus-visible, skip-link, `prefers-reduced-motion`.
- `/health` — проверка приложения и БД.

Дальше: этап 5–6 — SEO, sitemap, тесты и полировка.

## Быстрый старт

Нужен Docker с Compose.

```bash
cp .env.example .env
# обязательно поменяйте пароли и ADMIN_PASSWORD
# для локального демо-контента установите APP_SEED=true
docker compose up -d --build
```

Сайт: **http://localhost:8090**  
Админка: **http://localhost:8090/admin**  
Проверка: **http://localhost:8090/health**

При недоступной БД `/health` отвечает `503` с `{"status":"degraded","database":"error"}`.

Первый админ создаётся из `ADMIN_EMAIL` / `ADMIN_PASSWORD` при seed.
После входа смените пароль и отключите `APP_SEED` в продакшене.

Если порт 8090 занят, поменяйте `APP_PORT` в `.env`.  
Если Docker не может писать в `~/.docker`:

```bash
export DOCKER_CONFIG="$PWD/.docker"
mkdir -p "$DOCKER_CONFIG"
```

Миграции применяются автоматически при старте `app`: entrypoint ждёт MySQL и запускает
`migrate`. Демо-данные (15 работ и 3 категории) засеваются
только при `APP_SEED=true`; в `.env.example` он выключен, чтобы случайно не залить демо
в production. Медиа работ лежит в `database/seed/media` и при seed копируется в
`storage/media`. Повторный seed не перезаписывает существующие работы, но досоздаёт
недостающие работы и изображения; для обновлённой работы `gorkiy-med` он дополнительно
актуализирует название, описание, роль, инструменты, обложку и постер.

## Проверка нативного Ubuntu-хоста

Перед развёртыванием без Docker есть два диагностических скрипта. Они только проверяют,
ничего не устанавливают и не меняют:

```bash
# системные пакеты, PHP/FPM, nginx, MySQL, FFmpeg, права и проект
sudo APP_DIR=/var/www/bydesign.su bash deploy/check-host.sh

# приложение, .env, БД, медиа (можно запускать отдельно)
php deploy/check-app.php
```

`check-host.sh` по умолчанию считает каталогом проекта родителя `deploy/`; `APP_DIR`
позволяет указать явный путь. Скрипт возвращает код `1`, если есть `FAIL`, и печатает
базовый набор пакетов Ubuntu. Для PHP 8.4 нужны версионные пакеты `php8.4-*`.
`check-app.php` требует `vendor/autoload.php` и проверяет подключение к БД, таблицы,
права на `storage`, наличие медиафайлов и работу `gorkiy-med`.

## Деплой через GitHub Actions

Workflow: [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml).
Запускается при push в `main` и вручную через `workflow_dispatch`.

Требуемые secrets или variables репозитория:

| Имя | Назначение |
| --- | --- |
| `DEPLOY_HOST` | IP/домен сервера |
| `DEPLOY_PORT` | SSH-порт, по умолчанию 22 |
| `DEPLOY_USER` | SSH-пользователь |
| `DEPLOY_PASSWORD` | пароль SSH |

Что делает workflow:

- собирает production-`vendor` через `composer install --no-dev` на PHP 8.4;
- проверяет синтаксис PHP;
- синхронизирует проект в `/var/www/bydesign.su/` через `rsync --delete`;
- сохраняет на сервере `.env`, `storage/` и `.well-known/` — они исключены из синхронизации;
- запускает `php bin/migrate.php`;
- запускает `php bin/seed.php`: на пустой БД создаёт стартовый демо-набор, на существующей
  не перезаписывает работы, но досоздаёт недостающие работы и изображения, а для Bitter
  Honey обновляет описание и обложку;
- выставляет владельца `www-data` и права на `storage`, очищает Twig-кэш;
- перезагружает PHP-FPM, если у SSH-пользователя есть root или sudo без пароля.

Перед первым деплоем на сервере должны быть:

- Nginx с `root /var/www/bydesign.su/public;`;
- файл `/var/www/bydesign.su/.env` с production-настройками (`APP_DEBUG=false`,
  `DB_HOST=127.0.0.1`);
- MySQL с базой и пользователем из `.env`;
- каталог `storage/media` с пользовательскими медиа, если их нужно сохранить.

Workflow не копирует `.env` и не перезаписывает пользовательские файлы в `storage/media`.
Базу данных он мигрирует и запускает идемпотентный seed демо-контента, но не заливает
дамп текущей БД. Для проверки сервера перед первым запуском используй
`deploy/check-host.sh`.

## Разработка

Код можно монтировать в контейнер, чтобы не пересобирать образ после каждого
изменения PHP/Twig:

```bash
# один раз: зависимости на хосте
docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer \
  -v "$PWD":/app -w /app composer:2 install

docker compose -f compose.yaml -f compose.dev.yaml up -d
```

Публичные CSS/JS и так монтируются в Nginx из `public/`. `public/assets` дополнительно
монтируется в `app` read-only, чтобы версия ассетов по mtime менялась без пересборки.
В dev-режиме также монтируется весь проект в `app`.

## Команды

```bash
make up          # production image, собрать и запустить
make down        # остановить
make dev         # dev-override с bind mount
make logs        # логи app + nginx
make shell       # shell внутри app
make migrate     # применить миграции
make seed        # добить демо-данные
make fresh       # удалить БД и media, поднять заново (разрушительно)
make lint        # php -l по проекту
```

## Админка

- `/admin` — дашборд с количеством работ, категорий, рейтингом и последними изменениями.
- `/admin/works` — список, поиск, редактирование, удаление.
- `/admin/works/create` — форма: описание, мультикатегории, обложка, галерея, MP4/URL,
  постер, рейтинг, год, роль, клиент, инструменты, статус, избранное, порядок.
- `/admin/categories` — создание/редактирование/удаление; категорию с работами удалить нельзя.
- `/admin/profile` — имя, био, контакты, аватар.

Загрузки:

- изображения — JPEG/PNG/WebP до 8 МБ, ресайз и WebP через GD;
- видео — MP4 (H.264/AAC) до 512 МБ, faststart и постер через FFmpeg;
- внешний URL — прямая ссылка на MP4;
- файлы лежат в `storage/media`, наружу отдаются через `/media/`;
- лимиты PHP/Nginx — 512 МБ.

Сессия: HttpOnly + SameSite=Lax, `session_regenerate_id` при входе; все POST защищены
CSRF; неудачные входы ограничены 5 попытками за 15 минут.

## API

`GET /api/works/{slug}` — данные работы для модалки:

```json
{
  "slug": "aura-fintech",
  "title": "AURA — финтех без трения",
  "rating": 5,
  "categories": [{"slug": "ux-ui", "name": "UX/UI"}],
  "paragraphs": ["..."],
  "images": [],
  "video": {"type": "none"},
  "url": "http://localhost:8090/work/aura-fintech"
}
```

Ошибка: `404 {"error":"not_found"}`.

## Фильтр

- **С JS:** клик по пилюле скрывает/показывает уже отрендеренные карточки,
  обновляет URL через `history.pushState`, работает `popstate` (назад/вперёд).
- **Без JS:** ссылка `/?category=ai-design` перезагружает страницу, сервер
  помечает неподходящие карточки `hidden`; всё остаётся доступным.
- Счётчик и пустое состояние обновляются в обоих режимах.

## Модалка кейса

- Клик по карточке: fetch `/api/works/{slug}` и `<dialog>` без перезагрузки.
- URL: `/?work=aura-fintech` (сохраняет `category`), deep link открывает модалку
  сразу; кнопка «назад» закрывает её.
- Закрытие: крестик, Escape, клик по backdrop; фокус возвращается на карточку.
- Карусель: стрелки, миниатюры, счётчик, клавиши ←/→, свайп; видео-MP4 становится
  первым слайдом. Пока у работы нет загруженных изображений, показываются три
  демонстрационных CSS-слайда (обложка / процесс / деталь).
- Прямая ссылка `/work/{slug}` остаётся no-JS/SEO-страницей кейса.

## Структура

```
app/                 Controllers, Repositories, Support
bootstrap/app.php    сборка Slim, Twig, ленивое подключение к БД, error handler
config/settings.php  настройки из env
database/migrations/ SQL-миграции
database/seed/       медиа примеров для seed
bin/                 migrate, seed, wait-for-db, create-admin
public/              docroot, assets, index.php, favicon
resources/views/     Twig-шаблоны
routes/web.php       маршруты
docker/              Dockerfile, nginx, php.ini, entrypoint
storage/             cache, logs, uploads, media (named volume)
```

## Переменные окружения

| Переменная | Назначение |
|---|---|
| `APP_ENV`, `APP_DEBUG` | окружение и вывод ошибок |
| `APP_URL` | канонический URL |
| `APP_PORT` | внешний порт Nginx |
| `APP_SEED` | запускать seed при старте (`true` — для локального демо) |
| `DB_*` | доступ к MySQL |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | первый админ (создаётся seed) |

## Продакшен-заметки

- В production держите `APP_DEBUG=false` и `APP_SEED=false`.
- Смените `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `ADMIN_PASSWORD`.
- Ограничьте права на `.env`: `chmod 600 .env`.
- TLS лучше терминировать на Nginx хоста перед контейнером.
- Тома `db_data` и `media` — единственное состояние. Делайте бэкап.
- Образ приложения immutable: код копируется в образ. `public/` и `storage/`
  монтируются в Nginx; `public/assets/` дополнительно монтируется в `app` (read-only),
  чтобы версия ассетов по mtime менялась без пересборки. После изменений шаблонов/PHP:
  `docker compose up -d --build`.
- Security-заголовки Nginx добавлены и в `/assets/`, и в `/media/`; кэш статики
  использует `Cache-Control: immutable`, а URL ассетов меняется по mtime файла.
- В образе уже есть `pdo_mysql`, `gd` (WebP), `intl`, `zip`, `opcache`, `ffmpeg`/`ffprobe`.
- Шрифты Manrope и Inter лежат в `public/assets/fonts`.
- Папка `storage/media` — named volume; без неё загрузки не переживут пересоздание контейнера.

## Лицензия

Проприетарный проект. Шрифты Manrope и Inter — SIL Open Font License.
