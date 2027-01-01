<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\MappedObject;

#[MappedObject]
class DocumentWithoutId
{
    #[Field]
    public string $name;
}
