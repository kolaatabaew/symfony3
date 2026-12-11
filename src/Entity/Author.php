<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// класс для таблицы справочника авторов в БД
#[ORM\Entity]
class Author
{
    // первичный ключ с автоинкрементом
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    // строковое поле для ФИО автора
    #[ORM\Column(length: 150)]
    private ?string $fullName = null;

    public function getId(): ?int { return $this->id; }
    public function getFullName(): ?string { return $this->fullName; }
    public function setFullName(string $fullName): static { $this->fullName = $fullName; return $this; }

    // магический метод PHP: если попытаться вывести объект автора как текст, вернет его имя
    public function __toString(): string { return $this->fullName ?? ''; }
}
