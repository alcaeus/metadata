<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;

#[MappedObject]
class TestDocumentA
{
    #[Field]
    public string $notes = '';

    public function __construct(
        #[Id]
        public readonly int $id,
        #[Field(fieldName: 'fullName')]
        public readonly string $name,
    ) {
    }
}
