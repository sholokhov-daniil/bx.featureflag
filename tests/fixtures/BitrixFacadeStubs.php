<?php

declare(strict_types=1);

namespace Bitrix\Main {
    class Error
    {
        public function __construct(private string $message, string $code = '', mixed $customData = null) {}
        public function getMessage(): string { return $this->message; }
    }

    class Result
    {
        private array $data = [];
        private array $errors = [];
        public function setData(array $data): static { $this->data = $data; return $this; }
        public function getData(): array { return $this->data; }
        public function addError(Error $error): static { $this->errors[] = $error; return $this; }
        public function addErrors(array $errors): static { array_push($this->errors, ...$errors); return $this; }
        public function isSuccess(): bool { return $this->errors === []; }
        public function getErrorMessages(): array { return array_map(static fn(Error $error) => $error->getMessage(), $this->errors); }
    }
}

namespace Bitrix\Main\ORM\Data {
    class AddResult extends \Bitrix\Main\Result {}
    class DeleteResult extends \Bitrix\Main\Result {}
}

namespace Bitrix\Main\DI {
    class ServiceLocator
    {
        private static ?self $instance = null;
        private array $services = [];
        public static function getInstance(): self { return self::$instance ??= new self(); }
        public function set(string $id, object $service): void { $this->services[$id] = $service; }
        public function get(string $id): object { return $this->services[$id]; }
    }
}

namespace {
    function AddMessage2Log(\Throwable $error, string $source): void {}
}
