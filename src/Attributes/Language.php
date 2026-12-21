<?php

declare(strict_types=1);

namespace CalebDW\SqlEntities\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Language
{
    public function __construct(
        public string $language,
    ) {
    }
}
