<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\DbReference;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\IdReference;
use Alcaeus\Metadata\Attribute\MappedObject;

#[MappedObject]
class Post
{
    #[Id]
    public int $id;

    #[IdReference(store: 'authors')]
    public Author $author;

    #[DbReference(store: 'admins', fieldName: 'approvedBy')]
    public ?Author $approver = null;

    /** @var list<Author> */
    #[IdReference(store: 'authors')]
    public array $reviewers = [];

    /** @var array<string, ?Author>|null */
    #[DbReference(store: 'authors')]
    public ?array $roles = null;
}
