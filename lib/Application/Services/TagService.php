<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Services;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\Result;
use Bitrix\Main\SystemException;
use Sholokhov\Featureflag\ORM\FeatureTable;
use Sholokhov\Featureflag\ORM\FeatureTagTable;

class TagService
{
    /**
     * Возвращает список тегов фича-флагов.
     *
     * @return Result{items: array<int, array<string, mixed>>} Результат со списком тегов.
     * @throws ArgumentException При ошибке ORM-запроса.
     * @throws ObjectPropertyException При ошибке чтения ORM-свойств.
     * @throws SystemException При системной ошибке ORM.
     */
    public function list(): Result
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = FeatureTagTable::query()
            ->setSelect([
                FeatureTagTable::FIELD_ID,
                FeatureTagTable::FIELD_NAME,
                FeatureTagTable::FIELD_SORT,
            ])
            ->setOrder([
                FeatureTagTable::FIELD_SORT => 'ASC',
                FeatureTagTable::FIELD_NAME => 'ASC',
                FeatureTagTable::FIELD_ID => 'ASC',
            ])
            ->fetchAll();

        return $this->success([
            'items' => $this->presenter->presentTags($rows),
        ]);
    }

    /**
     * Создаёт тег фича-флагов.
     *
     * @param string $name Название тега.
     *
     * @return Result{tag: array<string, mixed>} Результат создания тега.
     * @throws ArgumentException При ошибке ORM-запроса.
     * @throws ObjectPropertyException При ошибке чтения ORM-свойств.
     * @throws SystemException При системной ошибке ORM.
     */
    public function create(string $name): Result
    {
        $result = new Result();
        $name = $this->normalizeTagName($name);

        if (!$this->validateTagName($result, $name)) {
            return $result;
        }

        if ($this->isTagNameBusy($name)) {
            $this->errorMapper->addFieldError($result, AdminFeatureFlagField::NAME,
                $this->message('SHOLOKHOV_FEATUREFLAG_ERR_TAG_DUPLICATE'));
            return $result;
        }

        $createResult = FeatureTagTable::add([
            FeatureTagTable::FIELD_NAME => $name,
        ]);

        if (!$createResult->isSuccess()) {
            $this->errorMapper->appendErrors($result, $createResult);
            return $result;
        }

        return $this->withTagData($result, (int)$createResult->getId());
    }

    /**
     * Обновляет тег фича-флагов.
     *
     * @param string $id   Идентификатор тега.
     * @param string $name Новое название тега.
     *
     * @return Result{tag: array<string, mixed>} Результат обновления тега.
     * @throws ArgumentException При ошибке ORM-запроса.
     * @throws ObjectPropertyException При ошибке чтения ORM-свойств.
     * @throws SystemException При системной ошибке ORM.
     */
    public function update(string $id, string $name): Result
    {
        $result = new Result();
        $tagId = $this->parseTagId($result, $id);
        $name = $this->normalizeTagName($name);

        if ($tagId === null || !$this->validateTagName($result, $name)) {
            return $result;
        }

        if ($this->getTagRow($tagId, $result) === null) {
            return $result;
        }

        if ($this->isTagNameBusy($name, $tagId)) {
            $this->errorMapper->addFieldError($result, AdminFeatureFlagField::NAME,
                $this->message('SHOLOKHOV_FEATUREFLAG_ERR_TAG_DUPLICATE'));
            return $result;
        }

        $updateResult = FeatureTagTable::update($tagId, [
            FeatureTagTable::FIELD_NAME => $name,
        ]);

        if (!$updateResult->isSuccess()) {
            $this->errorMapper->appendErrors($result, $updateResult);
            return $result;
        }

        return $this->withTagData($result, $tagId);
    }

    /**
     * Удаляет тег фича-флагов.
     *
     * @param string $id Идентификатор тега.
     *
     * @return Result{id: int} Результат удаления тега.
     * @throws ArgumentException При ошибке ORM-запроса.
     * @throws ObjectPropertyException При ошибке чтения ORM-свойств.
     * @throws SystemException При системной ошибке ORM.
     */
    public function delete(string $id): Result
    {
        $result = new Result();
        $tagId = $this->parseTagId($result, $id);

        if ($tagId === null) {
            return $result;
        }

        if ($this->getTagRow($tagId, $result) === null) {
            return $result;
        }

        $this->detachTagFromFlags($tagId);

        $deleteResult = FeatureTagTable::delete($tagId);
        if (!$deleteResult->isSuccess()) {
            $this->errorMapper->appendErrors($result, $deleteResult);
            return $result;
        }

        return $result->setData([
            'id' => $tagId,
        ]);
    }



    /**
     * Нормализует название тега.
     *
     * @param string $name Исходное название тега.
     *
     * @return string Название без внешних пробелов.
     */
    private function normalizeTagName(string $name): string
    {
        return trim($name);
    }

    /**
     * Проверяет название тега и добавляет ошибку в Result при невалидном значении.
     *
     * @param Result $result Результат операции.
     * @param string $name   Название тега.
     *
     * @return bool true, если название валидно.
     */
    private function validateTagName(Result $result, string $name): bool
    {
        if ($name === '') {
            $this->errorMapper->addFieldError($result, AdminFeatureFlagField::NAME,
                $this->message('SHOLOKHOV_FEATUREFLAG_ERR_EMPTY_TAG_NAME'));
            return false;
        }

        if (mb_strlen($name) > self::MAX_TAG_NAME_LENGTH) {
            $this->errorMapper->addFieldError($result, AdminFeatureFlagField::NAME,
                $this->message('SHOLOKHOV_FEATUREFLAG_ERR_TAG_NAME_TOO_LONG'));
            return false;
        }

        return true;
    }

    /**
     * Преобразует идентификатор тега из строки запроса.
     *
     * @param Result $result Результат операции.
     * @param string $id     Идентификатор тега из API.
     *
     * @return int|null Положительный идентификатор или null при ошибке.
     */
    private function parseTagId(Result $result, string $id): ?int
    {
        $tagId = (int)trim($id);
        if ($tagId <= 0) {
            $this->errorMapper->addFieldError($result, AdminFeatureFlagField::ID,
                $this->message('SHOLOKHOV_FEATUREFLAG_ERR_TAG_INVALID_ID'));
            return null;
        }

        return $tagId;
    }

    /**
     * Проверяет, занято ли название тега.
     *
     * @param string   $name        Название тега.
     * @param int|null $exceptTagId Идентификатор тега, который нужно исключить из проверки.
     *
     * @return bool true, если название уже занято другим тегом.
     * @throws ArgumentException При ошибке ORM-запроса.
     * @throws ObjectPropertyException При ошибке чтения ORM-свойств.
     * @throws SystemException При системной ошибке ORM.
     */
    private function isTagNameBusy(string $name, ?int $exceptTagId = null): bool
    {
        $tag = $this->findTagByName($name);
        if ($tag === null) {
            return false;
        }

        return $exceptTagId === null || (int)$tag[FeatureTagTable::FIELD_ID] !== $exceptTagId;
    }

    /**
     * Загружает ORM-строку тега по идентификатору.
     *
     * @param int    $tagId  Идентификатор тега.
     * @param Result $result Результат операции для записи ошибки, если тег не найден.
     *
     * @return array<string, mixed>|null ORM-строка тега или null.
     * @throws ArgumentException При ошибке ORM-запроса.
     * @throws ObjectPropertyException При ошибке чтения ORM-свойств.
     * @throws SystemException При системной ошибке ORM.
     */
    private function getTagRow(int $tagId, Result $result): ?array
    {
        $row = FeatureTagTable::query()
            ->setSelect([
                FeatureTagTable::FIELD_ID,
                FeatureTagTable::FIELD_NAME,
            ])
            ->where(FeatureTagTable::FIELD_ID, $tagId)
            ->fetch();

        if (!is_array($row)) {
            $this->errorMapper->addFieldError($result, AdminFeatureFlagField::ID,
                $this->message('SHOLOKHOV_FEATUREFLAG_ERR_TAG_NOT_FOUND'));
            return null;
        }

        return $row;
    }

    /**
     * Ищет ORM-строку тега по названию.
     *
     * @param string $name Название тега.
     *
     * @return array<string, mixed>|null ORM-строка тега или null.
     * @throws ArgumentException При ошибке ORM-запроса.
     * @throws ObjectPropertyException При ошибке чтения ORM-свойств.
     * @throws SystemException При системной ошибке ORM.
     */
    private function findTagByName(string $name): ?array
    {
        $row = FeatureTagTable::query()
            ->setSelect([
                FeatureTagTable::FIELD_ID,
                FeatureTagTable::FIELD_NAME,
            ])
            ->where(FeatureTagTable::FIELD_NAME, $name)
            ->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Устанавливает свежие данные тега в Result.
     *
     * @param Result $result Результат операции с тегом.
     * @param int    $tagId  Идентификатор тега.
     *
     * @return Result Результат с подготовленным тегом, если тег найден.
     * @throws ArgumentException При ошибке ORM-запроса.
     * @throws ObjectPropertyException При ошибке чтения ORM-свойств.
     * @throws SystemException При системной ошибке ORM.
     */
    private function withTagData(Result $result, int $tagId): Result
    {
        $tag = $this->getTagRow($tagId, $result);
        if ($tag === null) {
            return $result;
        }

        return $result->setData([
            'tag' => $this->presenter->presentTag($tag),
        ]);
    }

    /**
     * Снимает удаляемый тег со всех фича-флагов.
     *
     * @param int $tagId Идентификатор удаляемого тега.
     *
     * @return void
     * @throws ArgumentException При ошибке ORM-entity.
     * @throws SystemException При системной ошибке ORM.
     */
    private function detachTagFromFlags(int $tagId): void
    {
        $connection = FeatureTable::getEntity()->getConnection();
        $sqlHelper = $connection->getSqlHelper();
        $featureTable = $sqlHelper->quote(FeatureTable::getTableName());
        $tagField = $sqlHelper->quote(FeatureTable::FIELD_TAG_ID);

        $connection->queryExecute("UPDATE {$featureTable} SET {$tagField} = NULL WHERE {$tagField} = {$tagId}");
    }
}