<?php

declare(strict_types=1);

namespace Alcaeus\Metadata;

use Alcaeus\Graph\Graph;
use Alcaeus\Metadata\Loader\Loader;
use Throwable;

final readonly class MetadataStore
{
    /** @var Graph<Metadata, null> */
    private Graph $metadata;

    public function __construct(private Loader $loader)
    {
        $this->metadata = new Graph();
    }

    public function getMetadata(string $className): Metadata
    {
        if (! $this->metadata->hasNode($className)) {
            $this->loadMetadata($className);
        }

        return $this->metadata->getNode($className)->data;
    }

    public function hasMetadata(string $className): bool
    {
        if ($this->metadata->hasNode($className)) {
            return true;
        }

        try {
            $this->loadMetadata($className);
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    private function loadMetadata(string $className): void
    {
        $metadata = $this->loader->load($className);
        $this->metadata->addNode($className, $metadata);
    }
}
