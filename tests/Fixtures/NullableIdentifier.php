<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Document;
use Alcaeus\Metadata\Attribute\Id;

#[Document]
class NullableIdentifier
{
    #[Id]
    public ?int $id = null;
}
