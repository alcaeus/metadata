<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use Alcaeus\Metadata\DocumentMetadata;

interface HasDocumentMetadata
{
    // phpcs:disable
    /** @var DocumentMetadata<object> */
    public DocumentMetadata $metadata {
        get;
    }
    // phpcs:enable
}
