<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TaskRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TaskRepository::class)]
class Task implements \JsonSerializable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private bool $done = false;

    public function __construct(
        #[ORM\Column(length: 255)]
        private string $title,
        #[ORM\Column(length: 128)]
        private string $authorName,
    ) {
    }

    public function complete(): void
    {
        $this->done = true;
    }

    /** @return array{id: ?int, title: string, authorName: string, done: bool} */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'authorName' => $this->authorName, 'done' => $this->done];
    }
}
