# eugeneerg/collections

[English](README.md) | **Русский**

Неизменяемые типизированные коллекции для PHP 8.2+. Тип элементов проверяется дважды:

- **при выполнении** — `Users::of($order)` бросает `InvalidElementType`;
- **статически** — PHPStan знает, что в `Users` лежат `User`, и сам сверяет объявленный тип с `@extends`.

Главный сценарий — доменные коллекции: `Users`, `OrderLines`, `Tags` со своим типом и инвариантами.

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

`assertInvariants()` вызывается для каждого нового экземпляра — в том числе для результатов `filter()`, `slice()`, `remove()`:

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

В инвариантах можно пользоваться операциями самой коллекции: `$this->unique()` или `$this->filter(...)` внутри `assertInvariants()` создают временные объекты, которые свою проверку пропускают — иначе она уходила бы в бесконечную рекурсию. Пережить проверку такой объект не должен: если сохранить его, например в свойство, будет `UncheckedInstanceEscaped`.

```php
protected function assertInvariants(): void
{
    if ($this->count() !== $this->unique()->count()) {
        throw new DuplicateTag();
    }
}
```

## Неизменяемость

Классы `readonly`, и PHP требует, чтобы наследники тоже были `readonly`. Каждая операция возвращает новый экземпляр; исходный не меняется. `ArrayAccess` нет намеренно: читайте через `get()` / `getOrNull()`.

Операции проверяют только то, что добавляют: `append()` проверяет новые элементы, а `filter()`, `sort()`, `slice()` или `reverse()` не проверяют ничего — элементы уже проверены при попадании в коллекцию. Инварианты проверяются для каждого нового экземпляра.

## Сборка в цикле

Каждый `append()` копирует список, поэтому добавление в цикле стоит O(n²). Для этого есть билдер: он проверяет каждый элемент один раз при добавлении и собирает список за O(n).

```php
$builder = Users::builder();

foreach ($rows as $row) {
    $builder->add(User::fromRow($row));
}

$users = $builder->build(); // Users, проверен один раз, инварианты применены
```

`ImmutableMap::builder()` работает так же — `put($key, $value)`, `putAll()` и `putMerged($key, $value, $combine)`, который объединяет значение с уже лежащим под этим ключом. После `build()` билдером можно пользоваться дальше.

| 5000 элементов, PHP 8.3 | время |
|---|---|
| `append()` в цикле | 35 мс |
| `builder()->add()` + `build()` | 1,5 мс |

## Сериализация

`serialize()` и `unserialize()` работают, Map сохраняет объекты-ключи. `unserialize()` проверяет данные так же, как конструктор: данные из кеша или очереди не могут подсунуть в коллекцию элементы не того типа или нарушить её инварианты.

## JSON и другие сырые данные

`json_decode()` даёт массивы, и превращать их в объекты — работа маппера, как и для любого типизированного массива. Два пути:

- [Valinor](https://github.com/CuyZ/Valinor) читает `@extends ImmutableList<User>` и собирает коллекции сам, включая вложенные; обратно тоже нормализует.
- `Hydrator` работает с любым маппером или с обычным кодом. Он обходит данные, сам собирает вложенные коллекции, а каждый остальной элемент отдаёт вашему замыканию вместе с ожидаемым типом и путём:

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
    'teams',                            // ошибки: "teams[red][0] ..."
);
```

Без замыкания значения берутся как есть. Результат собирается фабрикой коллекции, поэтому типы и инварианты проверяются как обычно; неитерируемые данные — `HydrationFailed` с путём.

Для своего моста (сериализатор, форма, маппер запросов) спросите у класса, что он хранит:

```php
$shape = CollectionShape::of(Users::class);
$shape->kind;      // CollectionKind::List (или Map, Set)
$shape->valueType; // InstanceOfType: User
$shape->keyType;   // только у Map
CollectionShape::isCollection($class);
```

`var_dump()` и отладчики показывают элементы (`__debugInfo()`), а не внутренние хеши. Symfony Serializer сам собирать коллекции не умеет: поставьте [eugeneerg/collections-symfony](https://github.com/EugeneErg/collections-symfony) — там денормализатор и показ элементов в `dump()`.

## ImmutableList

| | |
|---|---|
| Создание | `of(...)`, `fromIterable()`, `empty()`, `builder()`, `new X(iterable)` |
| Чтение | `get`, `getOrNull`, `first`, `firstOrNull`, `last`, `lastOrNull`, `contains`, `indexOf`, `findIndex`, `find`, `findOrNull`, `any`, `all`, `none`, `reduce`, `equals`, `count`, `isEmpty`, `toArray` |
| Тот же класс | `filter`, `reject`, `sort`, `sortBy`, `sortWith`, `reverse`, `slice`, `take`, `drop`, `unique`, `uniqueBy`, `append`, `appendAll`, `prepend`, `insert`, `replace`, `remove`, `concat`, `shuffle`, `chunk` → `list<static>`, `partition` → `[static, static]` |
| Другой тип | `map` → `ImmutableList<U>`, `mapInto(Users::class, fn)` → `Users`, `flatMap`, `groupBy` → `ImmutableMap<K, static>`, `keyBy` → `ImmutableMap<K, T>`, `countBy` → `ImmutableMap<K, int>`, `foldBy` → `ImmutableMap<K, R>`, `toSet` → `ImmutableSet<T>`, `zip` |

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

Методы: `of`, `fromIterable`, `empty`, `builder`, `contains`, `containsAll`, `containsAny`, `isSubsetOf`, `equals`, `with`, `without`, `union`, `intersect`, `diff`, `filter`, `reject`, `map` → `ImmutableSet<U>`, `mapInto`, `find`, `findOrNull`, `any`, `all`, `reduce`, `toList`, `toArray`, `count`, `isEmpty`.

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

Методы: `fromIterable`, `fromPairs`, `empty`, `builder`, `get`, `getOrNull`, `has`, `keys`, `values`, `pairs`, `with`, `withMerged`, `withAll`, `without`, `merge`, `filter`, `reject`, `map`, `mapInto`, `mapKeys`, `sortByKey`, `sortByValue`, `reduce`, `any`, `all`, `equals`, `toArray`.

`toArray()` и `json_encode()` бросают `UnsupportedKey`, если ключ не `int|string` или два ключа сливаются в один ключ массива (`1` и `"1"`).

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

## Рецепты

**Проиндексировать список в доменный Map:** передайте `keyBy()` в `fromIterable()` этого Map.

```php
$byEmail = UsersByEmail::fromIterable($users->keyBy(fn(User $u) => $u->email));
```

**Итоги по ключу:** `foldBy()`; тип Map выводится из замыканий.

```php
$totals = $postings->foldBy(
    fn(Posting $p) => $p->amount->currency,
    0,
    fn(int $sum, Posting $p) => $sum + $p->amount->cents,
); // ImmutableMap<Currency, int>
```

**Пары соседей:** `zip()` списка с самим собой, сдвинутым на один.

```php
$sorted = $events->sortBy(fn(Event $e) => $e->start);
$clash = $sorted->zip($sorted->drop(1))->findOrNull(fn(array $pair) => $pair[0]->overlaps($pair[1]));
```

**Заменить подходящие элементы, сохранив доменный тип:** `mapInto()` в свой же класс.

```php
$updated = $categories->mapInto(Categories::class, fn(Category $c) => $c->slug === $slug ? $c->withTitle($title) : $c);
```

**Объединение многих множеств:** `flatMap()` в список, затем `toSet()`.

```php
$accounts = $transactions->flatMap(fn(Transaction $t) => $t->accounts())->toSet();
```

**Типизированный результат без своего класса:** базовая коллекция, созданная пустой (`ImmutableMap::builder()`, `ImmutableMap::empty()`), для статического анализа не знает своих типов, и замыкания с типизированными параметрами к ней не подходят. Начинайте с данных (`fromIterable()`), используйте `foldBy()` или объявите маленький класс с `KEY_TYPE`/`VALUE_TYPE`.

## Статический анализ

**PHPStan.** В пакете есть расширение PHPStan, `extension.neon`: оно сверяет `TYPE`, `KEY_TYPE` и `VALUE_TYPE` с `@extends`. Подключите его в конфиге PHPStan:

```neon
includes:
    - vendor/eugeneerg/collections/extension.neon
```

Без расширения дженерики и типы элементов работают, пропадает только сверка `TYPE` с `@extends` — неверный элемент всё равно поймает проверка при выполнении.

**Psalm.** Дженерики и типы элементов работают: `first()` — `User`, `builder()->build()` — `Users`, `Users::of(1)` — ошибка. Сравнить `TYPE` с `@extends` Psalm не умеет, это остаётся проверке при выполнении. CI прогоняет Psalm на фикстуре с типичным использованием, чтобы совместимость не сломалась.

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
