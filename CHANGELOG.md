# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/) as described in the README.

## [Unreleased]

## [1.5.0] - 2026-12-22

### Added
- `lazy()` on lists and sets, and `LazyList`: a chain that runs one element at a time, keeps no intermediate lists and stops as soon as its result is known. `into(Users::class)` turns it back into a checked collection. `LazyList::from()` takes any iterable, such as a generator that reads a file.

## [1.4.2] - 2026-12-22

### Changed
- Maps keep an int or an ordinary string key as it is, without a separate copy: a map of 100 000 `string => int` takes no memory on top of the array it is made from (was 30 MB).
- A list or a map made from an array shares its memory.
- Faster: builders (about 3 times), `map()` of lists and maps (3 to 6 times), maps from arrays and lookups.
- `builder()` of a class with a wrong type declaration fails at once, not at the first element.

### Added
- `benchmarks/rivals/`: the same tasks in this library, noctud, ramsey, eboreum and loophp; not part of the package.

## [1.4.1] - 2026-12-12

### Fixed
- `MapBuilder` and `SetBuilder` were O(n²): every `put()`/`add()` copied all entries collected so far. Building a map of 100 000 entries took about two minutes; now 0.1 s.

### Added
- Benchmarks (`benchmarks/`, phpbench) against arrays and ramsey/collection; not part of the package.
- CI runs weekly, and a weekly canary workflow builds against the development versions of PHPStan and PHP.

### Changed
- README: links point to the shared documentation site.
- README: shorter; guides and recipes moved to the [documentation site](https://eugeneerg.github.io/docs/collections/), the README keeps the reference.
- README: Symfony Serializer and `dump()` support via [eugeneerg/collections-symfony](https://github.com/EugeneErg/collections-symfony).

## [1.4.0] - 2026-12-02

### Added
- `CollectionShape` and `CollectionKind`, plus `shape()` on every collection: what a collection class holds, for serializer bridges and mappers.
- `Hydrator::hydrate()`: builds a collection, nested ones included, from raw data such as decoded JSON; each element goes to a callback with its expected type and path.
- `__debugInfo()` on lists, maps and sets: `var_dump()` and debuggers show elements instead of internal hashes.
- Exceptions `NotACollection` and `HydrationFailed`.
- README: working with JSON (Valinor, `Hydrator`, `CollectionShape`).

## [1.3.1] - 2026-12-02

### Added
- `LICENSE` file (MIT), package metadata, and a dist that ships only `src/`, `stubs/`, `extension.neon`, `README.md` and `LICENSE`.
- README: versioning and backward-compatibility policy; recipe for replacing matching elements with `mapInto()`.

### Changed
- PHP requirement written as `^8.2` instead of `>=8.2`.

## [1.3.0] - 2026-12-02

### Added
- `ImmutableMap::withMerged()` and `MapBuilder::putMerged()`: combine a value with the one already under the key.
- `ImmutableList::foldBy()`: per-key fold into an `ImmutableMap`, with types inferred from the closures.
- README recipes section.

## [1.2.0] - 2026-12-02

Includes the fixes prepared as 1.1.2, which was not tagged separately.

### Added
- `ImmutableSet`, `SetBuilder` and the `SetCollection` interface: unique elements, O(1) membership, `union`, `intersect`, `diff`.
- `ImmutableList::findIndex()`, `uniqueBy()`, `countBy()`, `toSet()`.

### Fixed
- `assertInvariants()` that used the collection's own operations (`$this->unique()`) recursed until memory ran out. Temporaries of the class under check now skip their own check; keeping one throws `UncheckedInstanceEscaped`.
- `sort()`, `sortBy()` keys and map sorts without a comparator returned an arbitrary order for enums; they now throw `NotComparable` for values without a natural order.

## [1.1.1] - 2026-12-02

### Fixed
- Psalm reported `InvalidClassConstantType` on every domain collection.

### Changed
- The PHPStan check of `TYPE` against `@extends` moved to the package's PHPStan extension: include `vendor/eugeneerg/collections/extension.neon`.

## [1.1.0] - 2026-12-02

### Added
- `ImmutableList::builder()` / `ListBuilder` and `ImmutableMap::builder()` / `MapBuilder` for O(n) building in a loop.
- `InvalidSerializedData` exception.

### Changed
- Operations check only the elements they add; reordering and selecting operations check nothing. 5000 `append()` calls in a loop: 426 ms → 35 ms.
- `sortBy()` uses `array_multisort`: about 2.5× faster on large lists, still stable.

### Fixed
- `unserialize()` bypassed the type check and invariants.
- `Hashable` objects whose `identity()` returned `1` and `"1"` hashed alike but compared unequal.

## [1.0.0] - 2026-12-02

Complete rewrite; not compatible with 0.1.

### Added
- `ImmutableList` and `ImmutableMap`: `readonly`, element types checked at runtime and by PHPStan through the `TYPE` constant.
- `IntList`, `FloatList`, `StringList`; `Hashable`; domain invariants via `assertInvariants()`.

### Removed
- The mutable/immutable flag, `ArrayAccess`, string type declarations (function names, regular expressions), and the scalar, enum and helper collection classes of 0.1.

[Unreleased]: https://github.com/EugeneErg/Collections/compare/1.5.0...HEAD
[1.5.0]: https://github.com/EugeneErg/Collections/compare/1.4.2...1.5.0
[1.4.2]: https://github.com/EugeneErg/Collections/compare/1.4.1...1.4.2
[1.4.1]: https://github.com/EugeneErg/Collections/compare/1.4.0...1.4.1
[1.4.0]: https://github.com/EugeneErg/Collections/compare/1.3.1...1.4.0
[1.3.1]: https://github.com/EugeneErg/Collections/compare/1.3.0...1.3.1
[1.3.0]: https://github.com/EugeneErg/Collections/compare/1.2.0...1.3.0
[1.2.0]: https://github.com/EugeneErg/Collections/compare/1.1.1...1.2.0
[1.1.1]: https://github.com/EugeneErg/Collections/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/EugeneErg/Collections/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/EugeneErg/Collections/releases/tag/1.0.0
