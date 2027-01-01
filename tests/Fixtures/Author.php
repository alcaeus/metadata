<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\DbReference;
use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;

#[MappedObject]
class Author
{
    #[Id]
    public int $id;

    #[Field]
    public string $name = 'unnamed';

    #[DbReference(store: 'authors')]
    public ?Author $mentor = null;
}
