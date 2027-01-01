<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use Alcaeus\Metadata\ObjectMetadata;

interface HasObjectMetadata
{
    // phpcs:disable
    /** @var ObjectMetadata<object> */
    public ObjectMetadata $metadata {
        get;
    }
    // phpcs:enable
}
