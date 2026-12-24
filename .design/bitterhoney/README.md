# «Горький мёд» — AI-клип

Исходники оформления карточки `gorkiy-med` для сайта bydesign.

- `slides/` — HTML/CSS-макеты обложки, двух слайдов и постера; кадры лежат в `slides/frames`.
- `cover.png`, `city.png`, `embrace.png`, `poster.png` — итоговые изображения.
- `site-card.png`, `site-modal.png` — как карточка выглядит на сайте.

Видео и WebP-версии изображений загружены в работающий сайт (БД и volume `storage/media`).
Для развёртывания медиа примера продублированы в `database/seed/media` и копируются
`bin/seed.php` в `storage/media`.
Исходный клип: https://x-bot.su/bitterhoney.mp4 (HEVC 1080×1920); на сайте — H.264/AAC версия 56 сек.
