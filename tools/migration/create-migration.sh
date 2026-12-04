#!/usr/bin/env bash

set -euo pipefail

read -r -p 'Название миграции (латиница, цифры, _ или -): ' name

if [[ ! "$name" =~ ^[A-Za-z0-9][A-Za-z0-9_-]*$ ]]; then
    printf 'Ошибка: используйте латинские буквы, цифры, _ или -; первый символ должен быть буквой или цифрой.\n' >&2
    exit 1
fi

script_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
module_root="$(cd -- "$script_dir/../.." && pwd)"
migrations_dir="$module_root/migrations"
mkdir -p "$migrations_dir"

timestamp="$(date +%Y%m%d%H%M%S%3N)"
filename="${timestamp}_${name}.php"
filepath="$migrations_dir/$filename"

if ! (
    set -o noclobber
    cat > "$filepath" <<'PHP'
<?php

declare(strict_types=1);

use Sholokhov\Featureflag\Infrastructure\Migration\Migration;

return new class extends Migration {
    public function up(): void
    {
    }

    public function down(): void
    {
    }
};
PHP
); then
    printf 'Ошибка: миграция уже существует: %s\n' "$filepath" >&2
    exit 1
fi

printf 'Создана миграция: %s\n' "$filepath"
