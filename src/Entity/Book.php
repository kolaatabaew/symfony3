<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class Book
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'Введите название книги')]
    #[Assert\Length(min: 2, max: 200)]
    private ?string $title = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'Укажите количество страниц')]
    #[Assert\Positive(message: 'Количество страниц должно быть больше 0')]
    private ?int $pages = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'Укажите год издания')]
    #[Assert\Range(min: 1800, max: 2026)]
    private ?int $publishYear = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $coverFilename = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выберите автора')]
    private ?Author $author = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Выберите жанр')]
    private ?Genre $genre = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void { $this->createdAt = new \DateTimeImmutable(); }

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
