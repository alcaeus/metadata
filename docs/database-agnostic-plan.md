# Making the library database-agnostic

Status: all steps implemented

## Goal

The library is tied to MongoDB: its vocabulary is collections and documents, and every type is a BSON codec. It should
map PHP objects to any kind of storage: SQL tables and views, MongoDB collections, web services returning JSON or XML.

## Concepts

| Concept | Meaning |
|---|---|
| Store | Where objects are read from and saved to: a table, collection, view, web service, etc. Replaces "collection" |
| Object | One record in a store: a row, a document, a JSON object, an XML record. Replaces "document" |
| Field | A named part of an object |
| Embedding | An object nested in a field. The format decides whether that is a nested document, a JSON string, etc. |
| Reference | A link to another object, in the same or a different store |
| Format | How a kind of storage represents values: BSON, JSON, XML, SQL row. Every store has one |

A store is a mapped class in a particular place. The same class may be used in several stores.

## Mapping

A class describes what an object looks like, but not where it is kept. A store ties a mapped class to a storage:

```php
#[MappedObject]
class User
{
    #[Id]
    public Uuid $id;

    #[Field]
    public ?DateTimeImmutable $createdAt = null;
}

#[MappedObject]
class Post
{
    #[Id]
    public Uuid $id;

    #[Reference(store: 'users')]
    public User $author;
}
```

```php
$registry->addStore(new StoreMetadata('users', User::class, new JsonFormat()));
$registry->addStore(new StoreMetadata('posts', Post::class, new MongoDBFormat()));
$registry->addStore(new StoreMetadata('archived_posts', Post::class, new MongoDBFormat()));
```

| Class | Holds |
|---|---|
| `ObjectMetadata` | The class, its identifier and its fields. No store, no format |
| `StoreMetadata` | The name of the store, the class it holds and its format. Replaces `CollectionMetadata` |

- A class can be used in any number of stores, also several with the same format.
- `#[Id]` is optional, unlike today. Only classes with an identifier can be referenced. This may change later.
- The application defines the stores. What a name points to (connection, table, URL) is up to the storage layer.
- Codecs for a root object are built from a store, which provides both the class and the format.
- A reference names its target store, as it does today with a collection. The store has to hold the class of the
  property. It is looked up when first needed, so that stores can be added in any order.
- A reference points to the same store no matter which store the referencing object is in. Changing that per store is
  out of scope for now.

## Types

Values are converted directly between the stored value and the PHP property value. There is no intermediate
representation.

| Step | Where | Depends on the store |
|---|---|---|
| Describe the value, e.g. "nullable `DateTimeImmutable`" | `symfony/type-info`, kept in the metadata | No |
| Pick the codec for that description | The format | Yes |

```php
interface Codec
{
    public function canDecode(mixed $value): bool;
    public function decode(mixed $value): mixed;
    public function canEncode(mixed $value): bool;
    public function encode(mixed $value): mixed;
}

interface Format
{
    /** @param Type $type a description of the value, not a codec */
    public function codecFor(Type $type, MetadataRegistry $registry): Codec;
}
```

- **Shared codecs:** the core ships generic codecs, and a format replaces those it stores differently. A `Uuid` from
  symfony/uid is a string in JSON and XML (`StringUuidCodec`), and `BinData` subtype 4 in MongoDB (`BinaryUuidCodec`).
- **Composition:** a codec may wrap other codecs. An enum codec wraps the string or int codec of the format, so it is
  written once. Lists, maps, nullables and embeddings work the same way.
- **Laziness:** codecs for embedded objects build their field codecs on first use, so that self-referencing classes
  keep working.
- **New types:** register a codec for the class with each format that needs one. A format without a codec fails with a
  clear error.
- **Explicit types:** `#[Field(type: ...)]` takes a description, so a mapping never names a format-specific codec.
- **Differences within a format:** where the property type isn't enough (SQL `DATE` or `TIMESTAMP`, a legacy
  collection storing UUIDs as strings), a field carries an explicit type or a format-specific option. This can wait.
- **Unions:** which member matches depends on the stored representation, so ordering moves from `TypeGuesser` to the
  format. A format may reject unions it can't tell apart.

The description is symfony/type-info's `Type`, which already covers what is needed, so there is no `TypeGuesser`.
References add `ReferenceType` to it. `codecFor()` also takes the `MetadataRegistry`, to find mapped classes.

### Loose in, strict out

Decoding accepts anything that converts without loss. Encoding always produces the exact type.

| Target | Accepts | Rejects |
|---|---|---|
| int | `42`, `"42"`, `"-3"` | `"abc"`, `"42.5"`, `""`, values that overflow |
| float | ints, floats, numeric strings | other strings |
| bool | `true`, `false`, `0`, `1`, `"0"`, `"1"`, `"true"`, `"false"` | `"yes"`, `"abc"` |
| string | strings, ints, floats, `Stringable` | arrays, bools, `null` |

- These rules live in the shared scalar codecs.
- `decode()` and `canDecode()` have to agree.
- Unions try an exact match first, then a loose one, so `"42"` stays a string for `int|string`.

## Other MongoDB ties

| Today | Change |
|---|---|
| `#[Id]` sets the field name `_id` | The MongoDB format renames the identifier |
| `ReferenceResolver` receives the identifier as stored | It receives the decoded PHP value, so that a reference can cross formats |
| `#[IdReference]` and `#[DbReference]` | A neutral `#[Reference]`, plus `#[DbReference]` for MongoDB only |
| `ObjectId` is known to `TypeGuesser` | Its codec moves to the MongoDB namespace |
| `Type\Document::hydrate()` reads a BSON document | Lazy loading stays in the core, and the format reads the record |
| `FieldMetadata` encodes and decodes values | It only gets and sets PHP values; codecs do the rest |

A reference is stored in the format of the referencing object. The identifier of a `User` referenced from a MongoDB
`Post` is encoded as BSON there, even if users come from a JSON web service.

## Names

PHP reserves `object`, so nothing can be named `Object`.

| Today | New |
|---|---|
| `#[Document]` | `#[MappedObject]` |
| `DocumentMetadata` | `ObjectMetadata` |
| `DocumentMetadataStore` | `MetadataRegistry`, as "store" now means something else |
| `CollectionMetadata` | `StoreMetadata`, see [Mapping](#mapping) |
| `HasDocumentMetadata` | `HasObjectMetadata` |
| `Type\Document` | The MongoDB codec for mapped objects |
| `Type\ObjectType`, for unmapped classes | `PlainObject`, to tell it apart from mapped objects |

## Symfony components

- **Serializer:** `JsonEncoder` and `XmlEncoder` can turn text into arrays and back for those formats. Its normalizers
  are not used: they would take over object construction, and their string coercion is private and only applies to XML
  and CSV.
- **ObjectMapper:** maps objects to objects. Not needed in the library.
- **Form data transformers:** the idea of separate representations was considered, and left out in favour of composing
  codecs.

## Steps

One pull request each. The library is experimental and unpublished, so there is no backward compatibility layer.

- [x] **1. Loose in, strict out.** Apply the rules above to the current types. Independent of everything else.
- [x] **2. Decoded identifiers.** Change what `ReferenceResolver` receives.
- [x] **3. Renames.** Mechanical, no change in behaviour.
- [x] **4. Split types and codecs.** Own `Codec` and `Format` interfaces; fields keep the property type; the current BSON behaviour becomes the MongoDB format. The largest step.
- [x] **5. Neutral mapping.** Stores defined in the registry, `#[Reference]`, and `_id`, `ObjectId` and DBRef in the
  MongoDB namespace. `#[Id]` becomes optional.
- [x] **6. JSON format.** Needs no server, and shows whether the design really is neutral.
- [x] **7. Dependencies.** Make `ext-mongodb` and `mongodb/mongodb` optional. Splitting packages can come later.

Lazy loading and the class graph carry over. The README and `AGENTS.md` change along with each step.

## Open questions

1. **Does the library read and write stores?** Proposed: no. It provides metadata and codecs, and the storage layer
   does input and output.
2. **Is `Format` a good name?** It avoids having both "store" and "storage".

## Out of scope for now

- References that point to different stores depending on the referencing store
- Composite identifiers, common in SQL
- XML's choice between attributes and elements
