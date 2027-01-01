# Metadata Library

[![Tests](https://github.com/alcaeus/metadata/actions/workflows/tests.yml/badge.svg)](https://github.com/alcaeus/metadata/actions/workflows/tests.yml)
[![PHPStan](https://github.com/alcaeus/metadata/actions/workflows/phpstan.yml/badge.svg)](https://github.com/alcaeus/metadata/actions/workflows/phpstan.yml)
[![phpcs](https://github.com/alcaeus/metadata/actions/workflows/phpcs.yml/badge.svg)](https://github.com/alcaeus/metadata/actions/workflows/phpcs.yml)

> **⚠️ EXPERIMENTAL LIBRARY**
> This library is currently experimental and not yet ready for production use.
> The API may change significantly between versions. Use at your own risk.

A library to parse and manage mapping metadata for PHP classes stored in MongoDB. It reads attributes and property
types, and provides codecs to convert between objects and BSON.

## Features

- **Attribute mapping**: Map classes with `#[Document]`, `#[Id]` and `#[Field]`
- **Type guessing**: Field types are derived from native and PHPDoc property types
- **BSON codecs**: Every type implements `MongoDB\Codec\Codec`
- **Lazy loading**: Metadata is loaded on first use, and decoded documents are lazy objects
- **References**: Store a link to a document in another collection instead of embedding it
- **Class graph**: Classes may refer to themselves or to each other
- **Pluggable loaders**: Provide metadata from other sources by implementing `Loader`

## Requirements

- PHP 8.4 or higher
- `ext-mongodb` 2.1 or higher

## Installation

The library is not published on Packagist yet, so Composer needs to be told where to find it:

```bash
composer config repositories.alcaeus-metadata vcs https://github.com/alcaeus/metadata
```

```bash
composer require alcaeus/metadata:dev-main alcaeus/graph:@dev
```

## Basic Usage

### Mapping a Class

```php
use Alcaeus\Metadata\Attribute\Document;
use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\Id;
use MongoDB\BSON\ObjectId;

enum Status: string
{
    case Active = 'active';
    case Disabled = 'disabled';
}

#[Document]
class Address
{
    public function __construct(
        #[Id]
        public readonly int $id,
        #[Field]
        public string $city,
    ) {
    }
}

#[Document]
class User
{
    /** @var list<Address> */
    #[Field]
    public array $addresses = [];

    public function __construct(
        #[Id]
        public readonly ObjectId $id,
        #[Field(fieldName: 'fullName')]
        public string $name,
        #[Field]
        public Status $status = Status::Active,
        #[Field]
        public ?DateTimeImmutable $createdAt = null,
    ) {
    }
}
```

Every document class needs exactly one `#[Id]` property, which is stored as `_id`. Properties without a `#[Field]` or
`#[Id]` attribute are not mapped, and neither are static properties.

### Reading Metadata

```php
use Alcaeus\Metadata\DocumentMetadataStore;

$store = new DocumentMetadataStore();
$metadata = $store->getMetadata(User::class);

echo $metadata->className;                   // "User"
echo $metadata->identifier->propertyName;    // "id"
echo $metadata->fields['name']->fieldName;   // "fullName"
```

Fields are indexed by property name. `getMetadata()` throws `UnmappedClass` for a class without a `#[Document]`
attribute, while `tryGetMetadata()` returns `null`. Other mapping errors, such as a missing identifier, are only thrown
once the metadata is first used.

### Encoding and Decoding

`Type\Document` is a `MongoDB\Codec\DocumentCodec` built from the metadata of a class:

```php
use Alcaeus\Metadata\Type\Document as DocumentCodec;
use MongoDB\BSON\ObjectId;

$codec = new DocumentCodec($metadata);

$user = new User(new ObjectId(), 'Alice');
$user->addresses = [new Address(1, 'Berlin')];

$bson = $codec->encode($user);     // MongoDB\BSON\Document
$decoded = $codec->decode($bson);  // User

echo $decoded->name;               // "Alice"
echo $decoded->addresses[0]->city; // "Berlin"
```

Decoding does not call the constructor. It returns a lazy ghost: the identifier is set immediately, and the other fields
are decoded when first accessed.

As it is a regular codec, it can also be passed to a collection from
[`mongodb/mongodb`](https://github.com/mongodb/mongo-php-library):

```php
$collection = $client->getCollection('app', 'users', ['codec' => $codec]);
```

## Types

Unless a type is given explicitly, it is guessed from the property:

| PHP type                                 | Type                  | Stored as              |
|------------------------------------------|-----------------------|------------------------|
| `bool`, `int`, `float`, `string`         | `BoolType`, `IntType`, `FloatType`, `StringType` | The matching BSON type |
| `MongoDB\BSON\ObjectId`                  | `ObjectId`            | ObjectId               |
| `DateTime`, `DateTimeImmutable`          | `DateTime`            | UTC datetime           |
| `DateTimeInterface`                      | `DateTime`            | UTC datetime, decoded as `DateTimeImmutable` |
| Backed enum                              | `Enum`                | Backing value          |
| Class with `#[Document]`                 | `Document`            | Embedded document      |
| Any other class, `object`                | `ObjectType`          | Embedded document of its public properties |
| `list<T>`                                | `PackedArray`         | Array                  |
| `array`, `array<K, T>`, `T[]`            | `Hash`                | Embedded document      |
| `?T`                                     | `Nullable`            | `null` or the type of `T` |
| `A\|B`                                   | `Union`               | The first type that supports the value |
| `mixed`, no type                         | `Raw`                 | Unchanged              |

Decoding is lenient, encoding is strict: a scalar type accepts any value that converts to it without loss, and always
produces its own type. Anything else throws `UnsupportedValueException`.

| Type         | Decodes                                                      |
|--------------|--------------------------------------------------------------|
| `IntType`    | Integers, and strings of digits with an optional `-`         |
| `FloatType`  | Floats, integers and numeric strings without whitespace      |
| `BoolType`   | `true`, `false`, `0`, `1`, `'0'`, `'1'`, `'true'`, `'false'` |
| `StringType` | Strings, integers, floats and `Stringable` objects           |

A union picks the type that takes a value as it is, and only then one that has to convert it.

Use `list<T>` rather than `T[]` to store a BSON array. Intersection types and enums without a backing type are not
supported.

To override the guessed type, pass an instance of `Alcaeus\Metadata\Type\Type`:

```php
use Alcaeus\Metadata\Type\PackedArray;
use Alcaeus\Metadata\Type\StringType;

#[Field(type: new PackedArray(new StringType()))]
public array $tags = [];
```

## References

A `#[Field]` property holding a document class embeds the document. To store a link to a document in a collection
instead, use one of the reference attributes:

| Attribute      | Stored as                      |
|----------------|--------------------------------|
| `#[IdReference]` | The identifier of the document |
| `#[DbReference]` | A DBRef (`$ref` and `$id`)     |

```php
use Alcaeus\Metadata\Attribute\DbReference;
use Alcaeus\Metadata\Attribute\Document;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\IdReference;

#[Document]
class Post
{
    #[Id]
    public int $id;

    #[IdReference(collection: 'users')]
    public User $author;

    #[DbReference(collection: 'users', fieldName: 'approvedBy')]
    public ?User $approver = null;

    /** @var list<User> */
    #[IdReference(collection: 'users')]
    public array $reviewers = [];
}
```

The property has to be a document class, optionally nullable or in an array. Unions are not supported, and neither are
DBRefs to another database. Referencing an object without an identifier throws `MissingIdentifier`, as referenced
documents are not saved automatically.

### Resolving References

The library only maps references: loading the referenced objects is up to a `ReferenceResolver`, which is passed to the
metadata store:

```php
$store = new DocumentMetadataStore(referenceResolver: new MyReferenceResolver());
```

The resolver receives the identifier as the value of the `#[Id]` property, not as it is stored.

A resolver has to:

- return the same object for the same collection and identifier, or serializing cyclic references never ends
- not use `ReflectionClass::SKIP_INITIALIZATION_ON_SERIALIZE` for lazy objects, or they are serialized without data
- keep track of root documents itself, so that references back to them resolve to the same object

`Type\Document::hydrate()` can be used to fill a lazy object from a BSON document. See
[`IdentityMapReferenceResolver`](tests/Fixtures/IdentityMapReferenceResolver.php) for a minimal example.

Without a resolver, referenced objects only know their identifier, and accessing anything else throws
`ReferenceNotResolvable`.

## Custom Loaders

`DocumentMetadataStore` uses `AttributeLoader` by default. To map classes in another way, implement
`Alcaeus\Metadata\Loader\Loader` and pass it to the store:

```php
$store = new DocumentMetadataStore(new MyLoader());
```

## Development

### Running Tests

```bash
vendor/bin/phpunit
```

### Code Quality

```bash
# Run PHPStan static analysis
vendor/bin/phpstan analyse

# Check code style
vendor/bin/phpcs

# Fix code style
vendor/bin/phpcbf
```

## Architecture

- **DocumentMetadataStore**: Loads and caches metadata, and links classes in an
  [`alcaeus/graph`](https://github.com/alcaeus/graph) graph
- **Loader**: Builds the metadata for a class
- **DocumentMetadata/FieldMetadata**: Describe a mapped class and its properties
- **Type**: Codecs that convert values between PHP and BSON
- **ReferenceResolver**: Provides the objects for references

## License

This project is licensed under the MIT License.

## Contributing

This is an experimental library. Contributions are welcome, but please note that the API may change significantly
between versions.
