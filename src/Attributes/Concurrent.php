<?php

declare(strict_types=1);

namespace CalebDW\SqlEntities\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Concurrent
{
    public function __construct(
        public bool $concurrent = true,
    ) {
    }
}
