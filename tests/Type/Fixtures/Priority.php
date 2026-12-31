<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type\Fixtures;

enum Priority: int
{
    case Low = 1;
    case High = 2;
}
