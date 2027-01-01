<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;
use Alcaeus\Metadata\Attribute\Reference;
use stdClass;

#[MappedObject]
class UnmappedReference
{
    #[Id]
    public int $id;

    #[Reference(store: 'authors')]
    public stdClass $target;
}
