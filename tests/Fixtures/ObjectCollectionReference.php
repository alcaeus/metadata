<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Document;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\IdReference;
use ArrayObject;

#[Document]
class ObjectCollectionReference
{
    #[Id]
    public int $id;

    /** @var ArrayObject<int, Author> */
    #[IdReference(collection: 'authors')]
    public ArrayObject $target;
}
