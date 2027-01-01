<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Format;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\MetadataRegistry;
use Symfony\Component\TypeInfo\Type;

/** How a kind of storage represents values */
interface Format
{
    /** @param Type<mixed> $type */
    public function codecFor(Type $type, MetadataRegistry $registry): Codec;
}
