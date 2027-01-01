<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Attribute\Fixtures;

use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;

#[MappedObject]
class DocumentWithOnlyIdentifier
{
    #[Id]
    private string $id;

    private string $unmappedProperty;

    private static string $staticProperty;
}
