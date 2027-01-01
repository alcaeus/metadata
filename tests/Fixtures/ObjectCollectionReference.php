<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\IdReference;
use Alcaeus\Metadata\Attribute\MappedObject;
use ArrayObject;

#[MappedObject]
class ObjectCollectionReference
{
    #[Id]
    public int $id;

    /** @var ArrayObject<int, Author> */
    #[IdReference(store: 'authors')]
    public ArrayObject $target;
}
