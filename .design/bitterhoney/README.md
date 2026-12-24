# «Bitter Honey» — видео-арт

Исходники оформления карточки `gorkiy-med` для сайта bydesign.

- `slides/` — HTML/CSS-макеты обложки, пяти слайдов галереи и постера; кадры лежат в `slides/frames`.
- `cover.png`, `stage.png`, `city.png`, `cafe.png`, `corridor.png`, `embrace.png`, `poster.png` — итоговые изображения.
- `site-card.png`, `site-modal.png`, `site-gallery.png`, `site-modal-short.png` — как карточка выглядит на сайте.

Видео и WebP-версии изображений загружены в работающий сайт (БД и volume `storage/media`).
Для развёртывания медиа примера продублированы в `database/seed/media` и копируются
`bin/seed.php` в `storage/media`.
Исходный клип: https://x-bot.su/bitterhoney.mp4 (HEVC 1080×1920); на сайте — H.264/AAC версия 56 сек.
