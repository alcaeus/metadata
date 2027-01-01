<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\IdReference;
use Alcaeus\Metadata\Attribute\MappedObject;
use stdClass;

#[MappedObject]
class UnmappedReference
{
    #[Id]
    public int $id;

    #[IdReference(store: 'authors')]
    public stdClass $target;
}
