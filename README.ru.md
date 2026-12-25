# eugeneerg/collections

[English](README.md) | **Русский**

Неизменяемые типизированные коллекции для PHP 8.2+. Тип элементов проверяется дважды:

- **при выполнении** — `Users::of($order)` бросает `InvalidElementType`;
- **статически** — PHPStan знает, что в `Users` лежат `User`, и сам сверяет объявленный тип с `@extends`.

Главный сценарий — доменные коллекции: `Users`, `OrderLines`, `Tags` со своим типом и инвариантами.

**Документация:** [https://eugeneerg.github.io/docs/collections/](https://eugeneerg.github.io/docs/collections/) — гайды, рецепты и этот справочник (на английском).

## Установка

```bash
composer require eugeneerg/collections
```

Нужен PHP 8.2+. Если в проекте есть PHPStan, то версии 2.3.7 или новее: на более старых проверка `TYPE` даёт ложные ошибки, поэтому Composer не даст поставить пакет рядом с ними.

## Доменный список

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

`TYPE` — имя класса, интерфейса или enum, одно из `'int'`, `'float'`, `'string'`, `'bool'`, `'null'`, или непустой список для объединения:

```php
protected const TYPE = [Cat::class, Dog::class];   // @extends ImmutableList<Cat|Dog>
protected const TYPE = [User::class, 'null'];      // @extends ImmutableList<User|null>
protected const TYPE = ['int', 'string'];          // @extends ImmutableList<int|string>
```

С расширением библиотеки для PHPStan (см. [Статический анализ](#статический-анализ)) PHPStan проверяет, что `TYPE` соответствует `@extends`: `TYPE = Order::class` при `@extends ImmutableList<User>` — ошибка `classConstant.phpDocType`, класс без `@extends` — ошибка `missingType.generics`. Наследник, забывший `TYPE`, падает с `InvalidTypeDeclaration` при первом создании.

Для того, что `TYPE` не выражает, переопределите `elementType()`:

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

## Инварианты

`assertInvariants()` выполняется для каждого нового экземпляра, включая результаты `filter()`, `slice()` и `remove()`, поэтому никакая операция не создаст сломанную коллекцию:

```php
protected function assertInvariants(): void
{
    if ($this->isEmpty()) {
        throw new EmptyOrder();
    }
}
```

Инварианты могут пользоваться операциями самой коллекции — см. [Domain collections](https://eugeneerg.github.io/docs/collections/domain-collections).

## Неизменяемость

Классы `readonly`, как и их наследники. Каждая операция возвращает новый экземпляр; `ArrayAccess` нет. Операции проверяют только то, что добавляют, а инварианты — каждый новый экземпляр. Чтобы собрать коллекцию в цикле, берите `X::builder()`: это O(n), а `append()` в цикле — O(n²). См. [Lists, sets and maps](https://eugeneerg.github.io/docs/collections/lists-sets-maps).

## JSON, сериализация и фреймворки

Коллекции реализуют `JsonSerializable`; `serialize()`/`unserialize()` работают и проверяют данные. Собрать коллекции из JSON помогут [Valinor](https://github.com/CuyZ/Valinor) (работает из коробки), [eugeneerg/collections-symfony](https://github.com/EugeneErg/collections-symfony) для Symfony Serializer или `Hydrator` с любым маппером; `CollectionShape` описывает класс коллекции для своего моста. См. [JSON and frameworks](https://eugeneerg.github.io/docs/collections/json-and-frameworks).

## ImmutableList

| | |
|---|---|
| Создание | `of(...)`, `fromIterable()`, `empty()`, `builder()`, `new X(iterable)` |
| Чтение | `get`, `getOrNull`, `first`, `firstOrNull`, `last`, `lastOrNull`, `contains`, `indexOf`, `findIndex`, `find`, `findOrNull`, `any`, `all`, `none`, `reduce`, `equals`, `count`, `isEmpty`, `toArray` |
| Тот же класс | `filter`, `reject`, `sort`, `sortBy`, `sortWith`, `reverse`, `slice`, `take`, `drop`, `unique`, `uniqueBy`, `append`, `appendAll`, `prepend`, `insert`, `replace`, `remove`, `concat`, `shuffle`, `chunk` → `list<static>`, `partition` → `[static, static]` |
| Другой тип | `map` → `ImmutableList<U>`, `mapInto(Users::class, fn)` → `Users`, `flatMap`, `groupBy` → `ImmutableMap<K, static>`, `keyBy` → `ImmutableMap<K, T>`, `countBy` → `ImmutableMap<K, int>`, `foldBy` → `ImmutableMap<K, R>`, `toSet` → `ImmutableSet<T>`, `zip`, `lazy` → `LazyList<T>` |

`sort()`, ключи `sortBy()`, а также `sortByKey()`/`sortByValue()` без компаратора используют естественный порядок (`<=>`). Он разрешён только для скаляров, `null`, дат и массивов из них; для enum и прочих объектов `<=>` не даёт осмысленного порядка, поэтому эти методы бросают `NotComparable`. Сортируйте по скалярному ключу: `sortBy(fn(Status $s) => $s->value)`.

Готовые скалярные списки: `IntList` и `FloatList` (`sum`, `average`, `min`, `max`), `StringList` (`join`).

## ImmutableSet

Уникальные элементы в порядке первого появления. Добавление уже имеющегося элемента ничего не меняет.

```php
/** @extends ImmutableSet<Tag> */
final readonly class Tags extends ImmutableSet
{
    protected const TYPE = Tag::class;
}

$tags = Tags::of(new Tag('php'), new Tag('ddd'), new Tag('php')); // 2 тега
$tags->contains(new Tag('php'));                                  // true, O(1)
$tags->union($other)->intersect($filter)->diff($banned);          // O(1) на элемент
```

Равенство то же, что везде в библиотеке: строгое, а для объектов с `Hashable` — по `identity()`. Элементы должны хешироваться: int, string, float, bool, null или объекты, но не массивы.

Методы: `of`, `fromIterable`, `empty`, `builder`, `contains`, `containsAll`, `containsAny`, `isSubsetOf`, `equals`, `with`, `without`, `union`, `intersect`, `diff`, `filter`, `reject`, `map` → `ImmutableSet<U>`, `mapInto`, `find`, `findOrNull`, `any`, `all`, `reduce`, `lazy`, `toList`, `toArray`, `count`, `isEmpty`.

## ImmutableMap

Ключи сохраняют точный тип: `"1"`, `1`, `1.0` и `true` — разные ключи; ключом может быть объект.

```php
/** @extends ImmutableMap<UserId, User> */
final readonly class UsersById extends ImmutableMap
{
    protected const KEY_TYPE = UserId::class;
    protected const VALUE_TYPE = User::class;
}

$users = UsersById::fromPairs([[new UserId(1), $alice]]);
$users->get(new UserId(1)); // $alice — UserId реализует Hashable
```

Объекты сравниваются по экземпляру, а реализующие `Hashable` — по `identity()`. То же правило действует во множествах и в `contains()`, `indexOf()`, `unique()`, `uniqueBy()` и `equals()`.

Методы: `fromIterable`, `fromPairs`, `empty`, `builder`, `get`, `getOrNull`, `has`, `keys`, `values`, `pairs`, `with`, `withMerged`, `withAll`, `without`, `merge`, `filter`, `reject`, `map`, `mapInto`, `mapKeys`, `sortByKey`, `sortByValue`, `reduce`, `any`, `all`, `equals`, `toArray`, `count`, `isEmpty`.

`toArray()` и `json_encode()` бросают `UnsupportedKey`, если ключ не `int|string` или два ключа сливаются в один ключ массива (`1` и `"1"`).

## LazyList

`$users->lazy()` начинает цепочку, которая выполняется только при чтении результата, по одному элементу. Она не хранит промежуточных списков и останавливается, как только результат известен:

```php
$email = $users->lazy()->filter(fn(User $u) => $u->isActive())->map(fn(User $u) => $u->email)->first();
$ten = $users->lazy()->filter(fn(User $u) => $u->isActive())->take(10)->into(Users::class); // Users, проверен

$errors = LazyList::from(fn() => readLines('app.log'))->filter(isError(...))->take(100)->toArray();
```

Методы: `from`, `filter`, `reject`, `map`, `flatMap`, `take`, `takeWhile`, `drop`, `first`, `firstOrNull`, `reduce`, `into`, `toList`, `toArray`. Типы не проверяются до `into()`, а повторное чтение запускает цепочку заново. Генератор читается один раз; чтобы читать повторно, передайте замыкание, которое создаёт новый.

## Исключения

Все реализуют `EugeneErg\Collections\Exception\CollectionException`:

- `InvalidElementType` — элемент или ключ не того типа;
- `InvalidTypeDeclaration` — ошибка в `TYPE` (программная ошибка);
- `ElementNotFound` — нет индекса или ключа, пустая коллекция, `find()` без совпадений;
- `UnsupportedKey` — ключ нельзя использовать или перевести в массив;
- `InvalidSerializedData` — `unserialize()` получил не сериализованную коллекцию;
- `NotComparable` — естественный порядок запрошен для значений, у которых его нет;
- `UncheckedInstanceEscaped` — `assertInvariants()` сохранил временный объект своего класса;
- `NotACollection` — `CollectionShape::of()` получил класс, который не коллекция;
- `HydrationFailed` — `Hydrator` получил неитерируемые данные.

## Статический анализ

Дженерики работают в PHPStan и Psalm. Расширение для PHPStan ещё сверяет `TYPE`, `KEY_TYPE` и `VALUE_TYPE` с `@extends`; подключите его вручную:

```neon
includes:
    - vendor/eugeneerg/collections/extension.neon
```

См. [Static analysis](https://eugeneerg.github.io/docs/collections/static-analysis).

## Версии

Пакет следует [семантическому версионированию](https://semver.org/lang/ru/); изменения — в [CHANGELOG.md](CHANGELOG.md).

Публичное API, которое не ломается в пределах мажорной версии, — всё в пространстве имён `EugeneErg\Collections`, кроме:

- пространства имён `EugeneErg\Collections\Internal`;
- элементов с пометкой `@internal`, например конструкторов билдеров (билдеры получают через `X::builder()`).

Точки расширения входят в публичное API: константы `TYPE`, `KEY_TYPE`, `VALUE_TYPE` и protected-методы `elementType()`, `keyType()`, `valueType()`, `assertInvariants()`.

Не входят: текст сообщений исключений и более точные типы для PHPStan/Psalm, которые может добавить минорная версия. Минимальная версия PHP повышается только в мажорной версии.

## Разработка

```bash
composer check   # php-cs-fixer, phpstan (level max + strict rules + bleeding edge), phpunit
```

CI прогоняет тесты на PHP 8.2–8.5, в том числе с минимальными версиями зависимостей, и считает покрытие. Мутационное тестирование (Infection) должно давать MSI 100%.

Тест `tests/PHPStan` прогоняет PHPStan по фикстурам и сверяет найденные ошибки с пометками `// error: <identifier>` — так связка `TYPE` ↔ `@extends` и вывод дженериков защищены от регрессий при обновлении PHPStan.

Концепция и журнал решений — в [docs/concept.md](docs/concept.md) и [docs/decisions.md](docs/decisions.md).
