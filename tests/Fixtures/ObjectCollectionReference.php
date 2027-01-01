<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;
use Alcaeus\Metadata\Attribute\Reference;
use ArrayObject;

#[MappedObject]
class ObjectCollectionReference
{
    #[Id]
    public int $id;

    /** @var ArrayObject<int, Author> */
    #[Reference(store: 'authors')]
    public ArrayObject $target;
}
