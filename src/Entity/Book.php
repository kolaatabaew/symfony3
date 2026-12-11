<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// связываем этот класс с таблицей book в базе данных
#[ORM\Entity]
class Book
{
    // первичный ключ с автоинкрементом (1, 2, 3...)
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // NotBlank запрещает пустое поле, Length ограничивает длину строки
    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Введите название книги')]
    #[Assert\Length(min: 2, max: 200, minMessage: 'Минимум 2 символа')]
    private ?string $title = null;

    // Positive пропускает только числа больше 0
    #[ORM\Column]
    #[Assert\NotBlank(message: 'Укажите количество страниц')]
    #[Assert\Positive(message: 'Число страниц должно быть больше 0')]
    private ?int $pages = null;

    // Range проверяет, что число попадает в нужный диапазон лет
    #[ORM\Column]
    #[Assert\NotBlank(message: 'Укажите год издания')]
    #[Assert\Range(min: 1800, max: 2026, notInRangeMessage: 'Год от 1800 до 2026')]
    private ?int $publishYear = null;

    // Types::TEXT для длинного текста, nullable разрешает оставить пустым (NULL в базе)
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    // в базе храним только имя файла, сама картинка лежит на диске в public/uploads/covers
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $coverFilename = null;

    // ManyToOne создаст в БД колонку author_id и при обращении к getAuthor() сама подтянет объект автора
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выберите автора')]
    private ?Author $author = null;

    // ManyToOne создаст колонку genre_id для связи с таблицей жанров
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выберите жанр')]
    private ?Genre $genre = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    // __construct срабатывает при вызове new Book() и фиксирует текущую дату создания
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // геттеры и сеттеры нужны, чтобы Symfony и Doctrine могли читать и менять закрытые (private) поля
    public function getId(): ?int { return $this->id; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }

    public function getPages(): ?int { return $this->pages; }
    public function setPages(int $pages): static { $this->pages = $pages; return $this; }

    public function getPublishYear(): ?int { return $this->publishYear; }
    public function setPublishYear(int $publishYear): static { $this->publishYear = $publishYear; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getCoverFilename(): ?string { return $this->coverFilename; }
    public function setCoverFilename(?string $coverFilename): static { $this->coverFilename = $coverFilename; return $this; }

    public function getAuthor(): ?Author { return $this->author; }
    public function setAuthor(?Author $author): static { $this->author = $author; return $this; }

    public function getGenre(): ?Genre { return $this->genre; }
    public function setGenre(?Genre $genre): static { $this->genre = $genre; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
}
