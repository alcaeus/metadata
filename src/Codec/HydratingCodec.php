<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

/** A codec for mapped objects, which can also fill an existing object, such as a lazy one */
interface HydratingCodec extends Codec
{
    /**
     * Sets all fields except the identifier, which lazy objects already have
     *
     * @param mixed $data The stored record
     */
    public function hydrate(object $object, mixed $data): void;
}
