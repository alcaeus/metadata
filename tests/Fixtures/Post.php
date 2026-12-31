<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\DbReference;
use Alcaeus\Metadata\Attribute\Document;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\IdReference;

#[Document]
class Post
{
    #[Id]
    public int $id;

    #[IdReference(collection: 'authors')]
    public Author $author;

    #[DbReference(collection: 'admins', fieldName: 'approvedBy')]
    public ?Author $approver = null;

    /** @var list<Author> */
    #[IdReference(collection: 'authors')]
    public array $reviewers = [];

    /** @var array<string, ?Author>|null */
    #[DbReference(collection: 'authors')]
    public ?array $roles = null;
}
