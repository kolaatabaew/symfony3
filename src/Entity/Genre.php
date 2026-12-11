<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// класс для таблицы справочника жанров в БД
#[ORM\Entity]
class Genre
{
    // первичный ключ с автоинкрементом
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    // строковое поле для названия жанра
    #[ORM\Column(length: 100)]
    private ?string $name = null;

    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    // магический метод PHP: превращает объект жанра в строку с названием
    public function __toString(): string { return $this->name ?? ''; }
}
