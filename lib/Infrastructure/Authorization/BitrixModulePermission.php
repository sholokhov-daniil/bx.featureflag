<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Authorization;

use Sholokhov\Featureflag\Application\Port\ModulePermissionInterface;

/**
 * Проверка прав доступа к модулю
 */
final class BitrixModulePermission implements ModulePermissionInterface
{
    /**
     * Полный доступ
     *
     * @return bool
     */
    public function hasFullAccess(): bool
    {
        return $this->getAccess() === 'X';
    }

    /**
     * Присутствует доступ на чтение данных
     *
     * @return bool
     */
    public function canRead(): bool
    {
        return $this->getAccess() >= 'R';
    }

    /**
     * У пользователя полный доступ
     *
     * @return bool
     */
    public function canWrite(): bool
    {
        return $this->getAccess() >= 'W';
    }

    /**
     * Доступ закрыт
     *
     * @return bool
     */
    public function isDenied(): bool
    {
        return $this->getAccess() === 'D';
    }

    /**
     * Возвращает уровень доступа к модулю
     *
     * @return string
     */
    public function getAccess(): string
    {
        global $APPLICATION;
        return (string)$APPLICATION->GetGroupRight('sholokhov.featureflag');
    }
}
