# Миграции

Добавляйте сюда PHP-файлы миграций с именами вида `YmdHisv_description.php`, например
`20261204153000123_add_color_to_tags.php`. Старые имена в формате `YmdHis` также поддерживаются.
Каждый файл должен возвращать анонимный класс,
унаследованный от `Sholokhov\Featureflag\Infrastructure\Migration\Migration`.

Раннер вызывается из кода обновления через `MigrationRunner` с `MigrationHistoryStore`.
Локально запустить ожидающие миграции можно из корня сайта командой
`php local/modules/sholokhov.featureflag/tools/migration/run-migrations.php`.
Посмотреть ожидающие миграции можно командой
`php local/modules/sholokhov.featureflag/tools/migration/list-pending-migrations.php`.
Скрипт только читает историю и не создаёт таблицу истории, если её ещё нет.
При ошибке скрипт выводит сообщение в `stderr` и завершается с кодом `1`.
Для отката одной последней миграции вызывайте `rollback()`. Не изменяйте и не удаляйте файл
после того, как он был применён.

Миграция `20261204170137483_ui_update_admin_panel.php` копирует административные JS-ресурсы
из `install/js/sholokhov/featureflag/admin/` в `/local/js/sholokhov/featureflag/admin/`.
Её нельзя откатить автоматически: предыдущие версии файлов на сайте не сохраняются.
