<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Document;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\IdReference;
use stdClass;

#[Document]
class UnmappedReference
{
    #[Id]
    public int $id;

    #[IdReference(collection: 'authors')]
    public stdClass $target;
}
