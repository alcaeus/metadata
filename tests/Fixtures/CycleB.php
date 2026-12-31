<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Document;
use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\Id;

#[Document]
class CycleB
{
    #[Id]
    public int $id;

    #[Field]
    public ?CycleA $a = null;
}
