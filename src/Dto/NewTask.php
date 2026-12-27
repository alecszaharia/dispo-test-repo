<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class NewTask
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        public string $title,
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 128)]
        public string $authorName,
    ) {
    }
}
