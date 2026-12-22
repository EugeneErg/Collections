# Benchmarks

phpbench suites for eugeneerg/collections against plain arrays and ramsey/collection. They live in their own Composer project, so the library's dependencies stay untouched; the library itself is installed from `..`.

```bash
cd benchmarks
composer install
vendor/bin/phpbench run --report=results
vendor/bin/phpbench run --report=results --group=chain   # build, chain or map
```

- `BuildBench`: a list of n objects from an array, through a builder, and with `append()` in a loop (O(n²), shown to explain builders).
- `ChainBench`: filter → sort → take 10 → map, also on a collection whose O(n) invariant runs for every intermediate result.
- `MapBench`: an index by a `Hashable` value object against an array keyed by its string, building and lookups.

The results are published on the [documentation site](https://eugeneerg.github.io/docs/collections/performance).

## Against other libraries

`rivals/` runs the same tasks in this library, noctud/collection, ramsey/collection, eboreum/collections and loophp/collection. It needs PHP 8.5; the *Rivals* workflow runs it on pull requests that change it, and by hand.

```bash
cd benchmarks/rivals
composer update
php compare.php
```
