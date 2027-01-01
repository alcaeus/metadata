<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Attribute\Fixtures;

use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\MappedObject;

#[MappedObject]
class DocumentWithoutIdentifier
{
    #[Field]
    private string $field;
}
