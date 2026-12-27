<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class NewTask
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $title;

    #[Assert\NotBlank]
    #[Assert\Length(max: 128)]
    public string $authorName;

    public function __construct(string $title, string $authorName)
    {
        $this->title = trim($title);
        $this->authorName = trim($authorName);
    }
}
