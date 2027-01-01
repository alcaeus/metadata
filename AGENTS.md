# AGENTS.md

Guidance for agents working on `alcaeus/metadata`, an experimental library for MongoDB mapping metadata. See the
[README](README.md) for usage.

## Commands

Requires PHP 8.4 or higher. Development also needs `ext-mongodb`. CI runs the tests on 8.4, 8.5 and 8.6, and on 8.4 with the lowest
dependencies.

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/phpcs
vendor/bin/phpcbf
```

Run the tests, PHPStan (level 10) and phpcs (Doctrine coding standard) before opening a pull request. No MongoDB server
is needed.

## Layout

- `src/Attribute`: `#[MappedObject]`, `#[Field]`, `#[Id]` and `#[Reference]`, which build the metadata
- `src/Loader`: the `Loader` interface and `AttributeLoader`
- `src/Codec`: the `Codec` interface and the codecs that all formats share
- `src/Format`: the `Format` interface, and `BaseFormat`, which picks codecs for types
- `src/MongoDB`: the BSON format and its codecs
- `src/Json`: the JSON format and its codecs
- `src/Type`: type descriptions that `symfony/type-info` does not have, such as references
- `src/Reference`: the `ReferenceResolver` interface and the default resolver
- `src/MetadataRegistry.php`: loads metadata, holds the stores and links classes in a graph
- `tests`: PHPUnit tests mirroring `src`, with fixtures in `Fixtures` directories

## Conventions

- Metadata loading must stay lazy, so that classes can reference themselves or each other. Reading
  `ObjectMetadata::$className` must not load the metadata, and `Loader::isMapped()` must be cheap.
- Only `src/MongoDB` may use `ext-mongodb` or `mongodb/mongodb`, which are optional.
- Tests that need MongoDB go in `tests/MongoDB`. CI runs all others without it, so they use `JsonFormat`.
- Metadata describes types and never names a codec or a format. Only `StoreMetadata` and formats do.
- The registry walks the types of the fields to connect classes, so a new wrapping type has to be handled there.
- Loading referenced objects and tracking their identity belong to the `ReferenceResolver` implementation, not to this
  library. Encoding a reference must not load the referenced object.
- A new property type needs a `Codec` implementation, a mapping in the formats, tests for both, and a row in the types
  table of the README.
- Keep `// phpcs:disable` and `// phpcs:enable` comments around property hooks, as in `src/ObjectMetadata.php`.
- Import functions with `use function` statements at the top of the file.
- Tests require coverage metadata such as `#[CoversClass]`, and new ones use the `Alcaeus\Tests\Metadata` namespace.
