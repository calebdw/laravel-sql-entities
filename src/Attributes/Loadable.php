<?php

declare(strict_types=1);

namespace CalebDW\SqlEntities\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Loadable
{
    public function __construct(
        public bool $loadable = true,
    ) {
    }
}
