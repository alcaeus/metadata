# Metadata Library

[![Tests](https://github.com/alcaeus/metadata/actions/workflows/tests.yml/badge.svg)](https://github.com/alcaeus/metadata/actions/workflows/tests.yml)
[![PHPStan](https://github.com/alcaeus/metadata/actions/workflows/phpstan.yml/badge.svg)](https://github.com/alcaeus/metadata/actions/workflows/phpstan.yml)
[![phpcs](https://github.com/alcaeus/metadata/actions/workflows/phpcs.yml/badge.svg)](https://github.com/alcaeus/metadata/actions/workflows/phpcs.yml)

> **⚠️ EXPERIMENTAL LIBRARY**
> This library is currently experimental and not yet ready for production use.
> The API may change significantly between versions. Use at your own risk.

A library to parse and manage mapping metadata for PHP classes stored in MongoDB. It reads attributes and property
types, and a format provides the codecs to convert between objects and what is stored. BSON for MongoDB and JSON are
included.

Classes only describe objects. A store ties a class to a place, such as a collection, and to the format used there.

## Features

- **Attribute mapping**: Map classes with `#[MappedObject]`, `#[Id]` and `#[Field]`
- **Property types**: Field types come from native and PHPDoc property types, described with `symfony/type-info`
- **Formats**: A format turns those types into codecs: `MongoDBFormat` for BSON, `JsonFormat` for JSON
- **Lazy loading**: Metadata is loaded on first use, and decoded documents are lazy objects
- **Stores**: Use a class in any number of places
- **References**: Store a link to an object in a store instead of embedding it
- **Class graph**: Classes may refer to themselves or to each other
- **Pluggable loaders**: Provide metadata from other sources by implementing `Loader`

## Requirements

- PHP 8.4 or higher

Depending on what you use:

- `MongoDBFormat` needs `ext-mongodb` and [`mongodb/mongodb`](https://github.com/mongodb/mongo-php-library), both 2.1
  or higher
- UUID properties need [`symfony/uid`](https://github.com/symfony/uid) 7.3 or higher

## Installation

The library is not published on Packagist yet, so Composer needs to be told where to find it:

```bash
composer config repositories.alcaeus-metadata vcs https://github.com/alcaeus/metadata
```

```bash
composer require alcaeus/metadata:dev-main alcaeus/graph:@dev
```

To use MongoDB, also require the MongoDB library:

```bash
composer require mongodb/mongodb
```

## Basic Usage

### Mapping a Class

```php
use Alcaeus\Metadata\Attribute\MappedObject;
use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\Id;
use MongoDB\BSON\ObjectId;

enum Status: string
{
    case Active = 'active';
    case Disabled = 'disabled';
}

#[MappedObject]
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

#[MappedObject]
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

An `#[Id]` property is optional, but only classes with one can be referenced. Properties without a `#[Field]` or `#[Id]`
attribute are not mapped, and neither are static properties. `MongoDBFormat` stores the identifier as `_id`.

### Reading Metadata

```php
use Alcaeus\Metadata\MetadataRegistry;

$registry = new MetadataRegistry();
$metadata = $registry->getMetadata(User::class);

echo $metadata->className;                   // "User"
echo $metadata->identifier->propertyName;    // "id"
echo $metadata->fields['name']->fieldName;   // "fullName"
```

Fields are indexed by property name. `getMetadata()` throws `UnmappedClass` for a class without a `#[MappedObject]`
attribute, while `tryGetMetadata()` returns `null`. Other mapping errors, such as a missing identifier, are only thrown
once the metadata is first used.

### Stores

A store has a name, a class and a format. The same class may be used in several stores:

```php
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\StoreMetadata;

$registry->addStore(new StoreMetadata('users', User::class, new MongoDBFormat()));
$registry->addStore(new StoreMetadata('archived_users', User::class, new MongoDBFormat()));
```

The library does not read or write stores. What a name points to is up to the code that does.

### Encoding and Decoding

`getCodec()` returns the codec for the objects of a store:

```php
use MongoDB\BSON\ObjectId;

$codec = $registry->getCodec('users');

$user = new User(new ObjectId(), 'Alice');
$user->addresses = [new Address(1, 'Berlin')];

$bson = $codec->encode($user);     // MongoDB\BSON\Document
$decoded = $codec->decode($bson);  // User

echo $decoded->name;               // "Alice"
echo $decoded->addresses[0]->city; // "Berlin"
```

Decoding does not call the constructor. It returns a lazy ghost: the identifier is set immediately, and the other fields
are decoded when first accessed.

With `MongoDBFormat`, it is a `MongoDB\Codec\DocumentCodec`, so it can also be passed to a collection from
[`mongodb/mongodb`](https://github.com/mongodb/mongo-php-library):

```php
$collection = $client->getCollection('app', 'users', ['codec' => $codec]);
```

## JSON

`Json\JsonFormat` maps the same classes to JSON. Its codecs work with the values of `json_decode()` and `json_encode()`,
so reading and writing the text is up to the caller:

```php
use Alcaeus\Metadata\Json\JsonFormat;

$registry->addStore(new StoreMetadata('api_users', User::class, new JsonFormat()));
$codec = $registry->getCodec('api_users');

$json = json_encode($codec->encode($user));
$decoded = $codec->decode(json_decode($json));
```

`User` above has an `ObjectId`, which only `MongoDBFormat` knows. To use it here, register a codec for it, as described
below.

The identifier keeps its field name. The types are stored like this:

| PHP type                             | Stored as                                                |
|--------------------------------------|----------------------------------------------------------|
| `bool`, `int`, `float`, `string`     | The matching JSON type                                   |
| `DateTimeInterface` and its classes  | RFC 3339 string with microseconds, keeping the offset    |
| `Symfony\Component\Uid\Uuid`         | RFC 4122 string                                          |
| Backed enum                          | Backing value                                            |
| Mapped and other objects             | Object                                                   |
| `list<T>`                            | Array                                                    |
| `array`, `array<K, T>`, `T[]`        | Object                                                   |

## Types

The type of a field is the type of the property. A format picks the codec for it. `MongoDBFormat` does so like this:

| PHP type                                 | `MongoDBFormat` codec  | Stored as              |
|------------------------------------------|------------------------|------------------------|
| `bool`, `int`, `float`, `string`         | `BoolCodec`, `IntCodec`, `FloatCodec`, `StringCodec` | The matching BSON type |
| `MongoDB\BSON\ObjectId`                  | `ObjectIdCodec`        | ObjectId               |
| `Symfony\Component\Uid\Uuid`             | `BinaryUuidCodec`      | Binary with subtype 4  |
| `DateTime`, `DateTimeImmutable`          | `DateTimeCodec`        | UTC datetime           |
| `DateTimeInterface`                      | `DateTimeCodec`        | UTC datetime, decoded as `DateTimeImmutable` |
| Backed enum                              | `EnumCodec`            | Backing value          |
| Class with `#[MappedObject]`             | `ObjectCodec`          | Embedded document      |
| Any other class, `object`                | `PlainObjectCodec`     | Embedded document of its public properties |
| `list<T>`                                | `ListCodec`            | Array                  |
| `array`, `array<K, T>`, `T[]`            | `MapCodec`             | Embedded document      |
| `?T`                                     | `NullableCodec`        | `null` or the type of `T` |
| `A\|B`                                   | `UnionCodec`           | The first type that supports the value |
| `mixed`, no type                         | `MixedCodec`           | Unchanged              |

Decoding is lenient, encoding is strict: a scalar codec accepts any value that converts to its type without loss, and
always produces that type. Anything else throws `UnsupportedValue`.

| Codec         | Decodes                                                      |
|---------------|--------------------------------------------------------------|
| `IntCodec`    | Integers, and strings of digits with an optional `-`         |
| `FloatCodec`  | Floats, integers and numeric strings without whitespace      |
| `BoolCodec`   | `true`, `false`, `0`, `1`, `'0'`, `'1'`, `'true'`, `'false'` |
| `StringCodec` | Strings, integers, floats and `Stringable` objects           |

A union picks the type that takes a value as it is, and only then one that has to convert it.

Use `list<T>` rather than `T[]` to store an array. Intersection types and enums without a backing type are not
supported. Neither are unmapped classes with non-public properties, including internal ones, as their data would be lost.

To override the type of the property, pass a type in PHPDoc syntax, or a `Symfony\Component\TypeInfo\Type`. Class names
are resolved like in the file of the property, so fully qualified names need a leading backslash:

```php
#[Field(type: 'list<string>')]
public array $tags = [];
```

To store a class in your own way, register a codec for it with the format. It has to implement
`Alcaeus\Metadata\Codec\Codec`:

```php
$format = new MongoDBFormat();
$format->register(Money::class, new MoneyCodec());
```

## References

A `#[Field]` property holding a mapped class embeds the object. To store a link to an object in a store instead, use
`#[Reference]`:

| Attribute                                   | Stored as                                          |
|---------------------------------------------|----------------------------------------------------|
| `#[Reference]`                              | The identifier of the object                       |
| `#[Alcaeus\Metadata\MongoDB\DbReference]` | A DBRef (`$ref` and `$id`) in MongoDB              |

```php
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;
use Alcaeus\Metadata\Attribute\Reference;
use Alcaeus\Metadata\MongoDB\DbReference;

#[MappedObject]
class Post
{
    #[Id]
    public int $id;

    #[Reference(store: 'users')]
    public User $author;

    #[DbReference(store: 'users', fieldName: 'approvedBy')]
    public ?User $approver = null;

    /** @var list<User> */
    #[Reference(store: 'users')]
    public array $reviewers = [];
}
```

The property has to be a mapped class, optionally nullable or in an array. Unions are not supported, and neither are
DBRefs to another database. The target store has to hold the class of the property, and may use another format than the
store of the referencing object. Formats other than MongoDB store a `#[DbReference]` as the identifier. Referencing an object without an identifier throws `MissingIdentifier`, as referenced
objects are not saved automatically.

### Resolving References

The library only maps references: loading the referenced objects is up to a `ReferenceResolver`, which is passed to the
metadata registry:

```php
$registry = new MetadataRegistry(referenceResolver: new MyReferenceResolver());
```

The resolver receives the identifier as the value of the `#[Id]` property, not as it is stored.

A resolver has to:

- return the same object for the same store and identifier, or serializing cyclic references never ends
- not use `ReflectionClass::SKIP_INITIALIZATION_ON_SERIALIZE` for lazy objects, or they are serialized without data
- keep track of root documents itself, so that references back to them resolve to the same object

The resolver also receives the registry. The `hydrate()` method of the codec that `getCodec()` returns for the target store
fills a lazy object from a record. See
[`IdentityMapReferenceResolver`](tests/Fixtures/IdentityMapReferenceResolver.php) for a minimal example.

Without a resolver, referenced objects only know their identifier, and accessing anything else throws
`ReferenceNotResolvable`.

## Custom Loaders

`MetadataRegistry` uses `AttributeLoader` by default. To map classes in another way, implement
`Alcaeus\Metadata\Loader\Loader` and pass it to the registry:

```php
$registry = new MetadataRegistry(new MyLoader());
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

- **MetadataRegistry**: Loads and caches metadata, and links classes in an
  [`alcaeus/graph`](https://github.com/alcaeus/graph) graph
- **Loader**: Builds the metadata for a class
- **ObjectMetadata/FieldMetadata**: Describe a mapped class and its properties
- **StoreMetadata**: Ties a class to a name and a format
- **Format**: Picks the codecs for the types of a kind of storage
- **Codec**: Converts values between PHP and what is stored
- **ReferenceResolver**: Provides the objects for references

## License

This project is licensed under the MIT License.

## Contributing

This is an experimental library. Contributions are welcome, but please note that the API may change significantly
between versions.
