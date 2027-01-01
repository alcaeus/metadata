<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;
use DateTimeImmutable;

#[MappedObject]
class UnmappedObjectField
{
    #[Id]
    public int $id;

    #[Field]
    public ?DateTimeImmutable $at = null;
}
