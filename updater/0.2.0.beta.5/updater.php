<?php

if (
    $updater->CanUpdateDatabase()
    && $updater->TableExists('sholokhov_featureflag_tags')
    && !$updater->ColumnExists('sholokhov_featureflag_tags', 'COLOR')
) {
    $updater->Query(
        "ALTER TABLE sholokhov_featureflag_tags ADD COLOR varchar(7) NOT NULL DEFAULT '#64748b'",
        'sholokhov_featureflag_tags',
    );
}

return true;
