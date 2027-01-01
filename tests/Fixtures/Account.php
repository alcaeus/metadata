<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;
use Alcaeus\Metadata\Attribute\Reference;
use DateTimeImmutable;
use stdClass;
use Symfony\Component\Uid\Uuid;

#[MappedObject]
class Account
{
    #[Id]
    public Uuid $id;

    #[Field]
    public ?DateTimeImmutable $createdAt = null;

    /** @var list<int> */
    #[Field]
    public array $scores = [];

    /** @var array<string, string> */
    #[Field(fieldName: 'labels')]
    public array $tags = [];

    #[Field]
    public ?stdClass $settings = null;

    #[Field]
    public ?Account $parent = null;

    #[Reference(store: 'authors')]
    public ?Author $author = null;
}
