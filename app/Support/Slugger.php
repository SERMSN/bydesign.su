<?php

declare(strict_types=1);

namespace App\Support;

use Cocur\Slugify\Slugify;

final class Slugger
{
    private Slugify $slugify;

    public function __construct()
    {
        $this->slugify = new Slugify();
    }

    public function slug(string $value, string $fallback = 'work'): string
    {
        $slug = $this->slugify->slugify(trim($value));

        if ($slug === '') {
            $slug = $fallback;
        }

        return mb_substr($slug, 0, 150);
    }
}
