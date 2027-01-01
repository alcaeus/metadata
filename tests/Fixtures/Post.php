<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;
use Alcaeus\Metadata\Attribute\Reference;
use Alcaeus\Metadata\MongoDB\DbReference;

#[MappedObject]
class Post
{
    #[Id]
    public int $id;

    #[Reference(store: 'authors')]
    public Author $author;

    #[DbReference(store: 'admins', fieldName: 'approvedBy')]
    public ?Author $approver = null;

    /** @var list<Author> */
    #[Reference(store: 'authors')]
    public array $reviewers = [];

    /** @var array<string, ?Author>|null */
    #[DbReference(store: 'authors')]
    public ?array $roles = null;
}
