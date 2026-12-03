# eugeneerg/collections

**English** | [Русский](README.ru.md)

Immutable typed collections for PHP 8.2+. The element type is checked twice:

- **at runtime**: `Users::of($order)` throws `InvalidElementType`;
- **statically**: PHPStan knows that `Users` holds `User` objects, and it checks the declared type against `@extends` on its own.

The main use case is domain collections such as `Users`, `OrderLines` or `Tags`, each with its own type and invariants.

## Installation

```bash
composer require eugeneerg/collections
```

It requires PHP 8.2+. If your project uses PHPStan, you need version 2.3.7 or newer. Older versions report false errors for the `TYPE` check, so Composer refuses to install the package next to them.

## A domain list

```php
use EugeneErg\Collections\ImmutableList;

/** @extends ImmutableList<User> */
final readonly class Users extends ImmutableList
{
    protected const TYPE = User::class;
}

$users = Users::of($alice, $bob);
$users = Users::fromIterable($repository->findAll());

Users::of($order);
// InvalidElementType: Users[0] expects User, got Order.
// PHPStan: Parameter #1 ...$items of static method ImmutableList<User>::of() expects User, Order given.
```

`TYPE` is a class, interface or enum name, or one of `'int'`, `'float'`, `'string'`, `'bool'` and `'null'`. For a union, use a non-empty list:

```php
protected const TYPE = [Cat::class, Dog::class];   // @extends ImmutableList<Cat|Dog>
protected const TYPE = [User::class, 'null'];      // @extends ImmutableList<User|null>
protected const TYPE = ['int', 'string'];          // @extends ImmutableList<int|string>
```

With the library's PHPStan extension (see [Static analysis](#static-analysis)), PHPStan checks that `TYPE` matches `@extends`: `TYPE = Order::class` with `@extends ImmutableList<User>` is a `classConstant.phpDocType` error, and a class without `@extends` is a `missingType.generics` error. A subclass that forgets `TYPE` throws `InvalidTypeDeclaration` the first time it is created.

For types that `TYPE` cannot express, override `elementType()`:

```php
/** @extends ImmutableList<positive-int> */
final readonly class Quantities extends ImmutableList
{
    protected static function elementType(): Type
    {
        return new CallbackType(static fn(mixed $v): bool => is_int($v) && $v > 0, 'positive-int');
    }
}
```

## Invariants

`assertInvariants()` runs for every new instance, including the results of `filter()`, `slice()` and `remove()`:

```php
/** @extends ImmutableList<OrderLine> */
final readonly class OrderLines extends ImmutableList
{
    protected const TYPE = OrderLine::class;

    protected function assertInvariants(): void
    {
        if ($this->isEmpty()) {
            throw new EmptyOrder();
        }
    }

    public function total(): Money
    {
        return $this->reduce(static fn(Money $sum, OrderLine $line): Money => $sum->add($line->total()), Money::zero());
    }
}
```

Invariants may use the collection's own operations: `$this->unique()` or `$this->filter(...)` inside `assertInvariants()` create temporaries that skip their own check, which would otherwise recurse forever. Such a temporary must not outlive the check: keeping one, for example in a property, throws `UncheckedInstanceEscaped`.

```php
protected function assertInvariants(): void
{
    if ($this->count() !== $this->unique()->count()) {
        throw new DuplicateTag();
    }
}
```

## Immutability

The classes are `readonly`, and PHP requires their subclasses to be `readonly` too. Every operation returns a new instance and leaves the original unchanged. There is no `ArrayAccess` on purpose: read with `get()` or `getOrNull()`.

Operations check only what they add: `append()` checks the new elements, while `filter()`, `sort()`, `slice()` or `reverse()` check nothing, because the elements were checked when they entered the collection. Invariants run for every new instance.

## Building in a loop

Every `append()` copies the list, so appending in a loop costs O(n²). Use a builder instead: it checks each element once as it is added and builds the list in O(n).

```php
$builder = Users::builder();

foreach ($rows as $row) {
    $builder->add(User::fromRow($row));
}

$users = $builder->build(); // Users, checked once, invariants applied
```

`ImmutableMap::builder()` works the same way with `put($key, $value)`, `putAll()` and `putMerged($key, $value, $combine)`, which combines the value with the one already under the key. A builder stays usable after `build()`.

| 5000 elements, PHP 8.3 | time |
|---|---|
| `append()` in a loop | 35 ms |
| `builder()->add()` + `build()` | 1.5 ms |

## Serialization

`serialize()` and `unserialize()` work, and maps keep object keys. `unserialize()` checks the data like the constructor does, so a payload from a cache or a queue cannot put elements of the wrong type into a collection, or break its invariants.

## JSON and other raw data

`json_decode()` gives arrays, and turning them into objects is a mapper's job, the same as for any typed array. Two ways:

- [Valinor](https://github.com/CuyZ/Valinor) reads `@extends ImmutableList<User>` and builds collections out of the box, including nested ones; it also normalizes them back.
- `Hydrator` works with any mapper or with plain code. It walks the data, builds nested collections itself, and gives every other element to your callback together with the type the collection expects and its path:

```php
use EugeneErg\Collections\Hydrator;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\Type;

$teams = Hydrator::hydrate(
    Teams::class,                       // ImmutableMap<string, Users>
    json_decode($json, true),
    fn(mixed $raw, Type $type, string $path) => $type instanceof InstanceOfType && $type->class === User::class
        ? new User($raw['name'])
        : $raw,
    'teams',                            // errors say "teams[red][0] ..."
);
```

Without a callback the values are used as they are. The result is built through the collection's factory, so types and invariants are checked as usual; data that is not iterable throws `HydrationFailed` with the path.

To write your own bridge (a serializer, a form, a request mapper), ask a class what it holds:

```php
$shape = CollectionShape::of(Users::class);
$shape->kind;      // CollectionKind::List (or Map, Set)
$shape->valueType; // InstanceOfType: User
$shape->keyType;   // for maps only
CollectionShape::isCollection($class);
```

`var_dump()` and debuggers show the elements (`__debugInfo()`), not the internal hashes. Symfony Serializer cannot build collection objects by itself: install [eugeneerg/collections-symfony](https://github.com/EugeneErg/collections-symfony), which adds a denormalizer and makes `dump()` show the elements.

## ImmutableList

| | |
|---|---|
| Create | `of(...)`, `fromIterable()`, `empty()`, `builder()`, `new X(iterable)` |
| Read | `get`, `getOrNull`, `first`, `firstOrNull`, `last`, `lastOrNull`, `contains`, `indexOf`, `findIndex`, `find`, `findOrNull`, `any`, `all`, `none`, `reduce`, `equals`, `count`, `isEmpty`, `toArray` |
| Same class | `filter`, `reject`, `sort`, `sortBy`, `sortWith`, `reverse`, `slice`, `take`, `drop`, `unique`, `uniqueBy`, `append`, `appendAll`, `prepend`, `insert`, `replace`, `remove`, `concat`, `shuffle`, `chunk` → `list<static>`, `partition` → `[static, static]` |
| Other type | `map` → `ImmutableList<U>`, `mapInto(Users::class, fn)` → `Users`, `flatMap`, `groupBy` → `ImmutableMap<K, static>`, `keyBy` → `ImmutableMap<K, T>`, `countBy` → `ImmutableMap<K, int>`, `foldBy` → `ImmutableMap<K, R>`, `toSet` → `ImmutableSet<T>`, `zip` |

`sort()`, `sortBy()` keys, and `sortByKey()`/`sortByValue()` without a comparator use natural order (`<=>`). It is allowed only for scalars, `null`, dates and arrays of them; for enums and other objects `<=>` gives no meaningful order, so these methods throw `NotComparable`. Sort by a scalar key instead: `sortBy(fn(Status $s) => $s->value)`.

Ready-made scalar lists: `IntList` and `FloatList` (`sum`, `average`, `min`, `max`), and `StringList` (`join`).

## ImmutableSet

Unique elements in order of first appearance. Adding an element that is already there changes nothing.

```php
/** @extends ImmutableSet<Tag> */
final readonly class Tags extends ImmutableSet
{
    protected const TYPE = Tag::class;
}

$tags = Tags::of(new Tag('php'), new Tag('ddd'), new Tag('php')); // 2 tags
$tags->contains(new Tag('php'));                                  // true, O(1)
$tags->union($other)->intersect($filter)->diff($banned);          // O(1) per element
```

Equality is the same as everywhere in the library: strict, and by `identity()` for objects that implement `Hashable`. Elements must be hashable: int, string, float, bool, null or objects, not arrays.

Methods: `of`, `fromIterable`, `empty`, `builder`, `contains`, `containsAll`, `containsAny`, `isSubsetOf`, `equals`, `with`, `without`, `union`, `intersect`, `diff`, `filter`, `reject`, `map` → `ImmutableSet<U>`, `mapInto`, `find`, `findOrNull`, `any`, `all`, `reduce`, `toList`, `toArray`, `count`, `isEmpty`.

## ImmutableMap

Keys keep their exact type: `"1"`, `1`, `1.0` and `true` are four different keys, and an object can be a key.

```php
/** @extends ImmutableMap<UserId, User> */
final readonly class UsersById extends ImmutableMap
{
    protected const KEY_TYPE = UserId::class;
    protected const VALUE_TYPE = User::class;
}

$users = UsersById::fromPairs([[new UserId(1), $alice]]);
$users->get(new UserId(1)); // $alice, because UserId implements Hashable
```

Objects are compared by instance, and objects that implement `Hashable` are compared by `identity()`. The same rule applies in sets and in `contains()`, `indexOf()`, `unique()`, `uniqueBy()` and `equals()`.

Methods: `fromIterable`, `fromPairs`, `empty`, `builder`, `get`, `getOrNull`, `has`, `keys`, `values`, `pairs`, `with`, `withMerged`, `withAll`, `without`, `merge`, `filter`, `reject`, `map`, `mapInto`, `mapKeys`, `sortByKey`, `sortByValue`, `reduce`, `any`, `all`, `equals`, `toArray`.

`toArray()` and `json_encode()` throw `UnsupportedKey` when a key is not `int|string`, or when two keys merge into one array key (`1` and `"1"`).

## Exceptions

All of them implement `EugeneErg\Collections\Exception\CollectionException`:

- `InvalidElementType`: an element or key has the wrong type;
- `InvalidTypeDeclaration`: `TYPE` is wrong (a programming error);
- `ElementNotFound`: no such index or key, the collection is empty, or `find()` found no match;
- `UnsupportedKey`: the key cannot be used, or cannot be converted to an array key;
- `InvalidSerializedData`: `unserialize()` got data that is not a serialized collection;
- `NotComparable`: natural order was requested for values that have none;
- `UncheckedInstanceEscaped`: `assertInvariants()` kept a temporary of its own class;
- `NotACollection`: `CollectionShape::of()` got a class that is not a collection;
- `HydrationFailed`: `Hydrator` got data that is not iterable.

## Recipes

**Index a list into a domain map:** pass `keyBy()` to the map's `fromIterable()`.

```php
$byEmail = UsersByEmail::fromIterable($users->keyBy(fn(User $u) => $u->email));
```

**Per-key totals:** `foldBy()`; the map type is inferred from the closures.

```php
$totals = $postings->foldBy(
    fn(Posting $p) => $p->amount->currency,
    0,
    fn(int $sum, Posting $p) => $sum + $p->amount->cents,
); // ImmutableMap<Currency, int>
```

**Neighbouring pairs:** `zip()` the list with itself shifted by one.

```php
$sorted = $events->sortBy(fn(Event $e) => $e->start);
$clash = $sorted->zip($sorted->drop(1))->findOrNull(fn(array $pair) => $pair[0]->overlaps($pair[1]));
```

**Replace matching elements, keeping the domain type:** `mapInto()` the own class.

```php
$updated = $categories->mapInto(Categories::class, fn(Category $c) => $c->slug === $slug ? $c->withTitle($title) : $c);
```

**Union of many sets:** `flatMap()` into a list, then `toSet()`.

```php
$accounts = $transactions->flatMap(fn(Transaction $t) => $t->accounts())->toSet();
```

**Typed results without a class:** a base collection created empty (`ImmutableMap::builder()`, `ImmutableMap::empty()`) has unknown types for static analysis, so closures with typed parameters do not fit it. Start from data (`fromIterable()`), use `foldBy()`, or declare a small class with `KEY_TYPE`/`VALUE_TYPE`.

## Static analysis

**PHPStan.** The package ships a PHPStan extension, `extension.neon`, that checks `TYPE`, `KEY_TYPE` and `VALUE_TYPE` against `@extends`. Include it in your PHPStan config:

```neon
includes:
    - vendor/eugeneerg/collections/extension.neon
```

Without the extension, generics and element types still work. Only the `TYPE` ↔ `@extends` check is missing, and the runtime check still catches a wrong element.

**Psalm.** Generics and element types work: `first()` is `User`, `builder()->build()` is `Users`, `Users::of(1)` is an error. Psalm cannot compare `TYPE` with `@extends`, so that mismatch is left to the runtime check. CI runs Psalm on a usage fixture to keep this working.

## Versioning

The package follows [Semantic Versioning](https://semver.org/); changes are listed in [CHANGELOG.md](CHANGELOG.md).

The public API, which does not break within a major version, is everything in the `EugeneErg\Collections` namespace except:

- the `EugeneErg\Collections\Internal` namespace;
- elements marked `@internal`, such as the builder constructors (get builders from `X::builder()`).

The extension points are part of the public API: the `TYPE`, `KEY_TYPE` and `VALUE_TYPE` constants, and the protected `elementType()`, `keyType()`, `valueType()` and `assertInvariants()` methods.

Not covered: the wording of exception messages, and more precise PHPStan/Psalm types, which a minor version may add. The minimum PHP version is raised only in a major version.

## Development

```bash
composer check   # php-cs-fixer, phpstan (level max + strict rules + bleeding edge), phpunit
```

CI runs the tests on PHP 8.2–8.5, including a run with the lowest dependencies, and measures coverage. Mutation testing with Infection must reach 100% MSI.

The `tests/PHPStan` test runs PHPStan on fixtures and compares its errors with the `// error: <identifier>` markers in them. This protects the `TYPE` ↔ `@extends` check and generics inference from regressions when PHPStan is upgraded.

The design and the decision log are in [docs/concept.md](docs/concept.md) and [docs/decisions.md](docs/decisions.md) (in Russian).
