<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Document;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\IdReference;

#[Document]
class UnionReference
{
    #[Id]
    public int $id;

    #[IdReference(collection: 'authors')]
    public Author|Post $target;
}
