# AGENTS.md

Guidance for agents working on `alcaeus/metadata`, an experimental library for MongoDB mapping metadata. See the
[README](README.md) for usage.

## Commands

Requires PHP 8.4 or higher with `ext-mongodb`. CI runs the tests on 8.4, 8.5 and 8.6.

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

- `src/Attribute`: `#[Document]`, `#[Field]`, `#[Id]`, `#[IdReference]` and `#[DbReference]`, which build the metadata
- `src/Loader`: the `Loader` interface and `AttributeLoader`
- `src/Type`: codecs, and `TypeGuesser`, which maps property types to them
- `src/Reference`: the `ReferenceResolver` interface and the default resolver
- `src/DocumentMetadataStore.php`: loads metadata and links classes in a graph
- `tests`: PHPUnit tests mirroring `src`, with fixtures in `Fixtures` directories

## Conventions

- Metadata loading must stay lazy, so that classes can reference themselves or each other. Reading
  `DocumentMetadata::$className` must not load the metadata, and `Loader::isMapped()` must be cheap.
- A type that delegates to other types implements `WrappingType`, and a type that links to a document class implements
  `HasDocumentMetadata`. The store relies on both to connect classes.
- Loading referenced objects and tracking their identity belong to the `ReferenceResolver` implementation, not to this
  library. Encoding a reference must not load the referenced object.
- A new property type needs a `Type` implementation, a mapping in `TypeGuesser`, tests for both, and a row in the types
  table of the README.
- Keep `// phpcs:disable` and `// phpcs:enable` comments around property hooks, as in `src/DocumentMetadata.php`.
- Import functions with `use function` statements at the top of the file.
- Tests require coverage metadata such as `#[CoversClass]`, and new ones use the `Alcaeus\Tests\Metadata` namespace.
