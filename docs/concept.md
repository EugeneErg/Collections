# Концепция eugeneerg/collections 1.0

> Статус: реализовано в ветке `modernize`. Решения и отвергнутые варианты — в [decisions.md](decisions.md).

## Ниша

Неизменяемые типизированные коллекции для PHP 8.2+, у которых тип элементов проверяется **дважды**:

- **при выполнении** — `new Users([$order])` бросает исключение;
- **статически** — PHPStan знает, что в `Users` лежат `User`, и протаскивает тип через цепочки.

Главный сценарий — **доменные коллекции** (DDD): `Users`, `OrderLines`, `Tags` — объекты-значения со своим типом и инвариантами, объявляемые в несколько строк.

Чего в нише нет у соседей: ramsey/collection проверяет тип, но изменяема; noctud/collection и loophp/collection неизменяемы, но значения при выполнении не проверяют (noctud при этом требует PHP 8.4 и при добавлении чужого типа расширяет тип, а не падает).

## Принципы

1. **Только неизменяемость.** Любая «модификация» возвращает новый экземпляр. Классы — `readonly` (PHP 8.2), поэтому и доменные наследники обязаны быть `readonly`: язык сам не даст сломать неизменяемость.
2. **Тип — однозначный и сверяется с `@extends`.** В константе `TYPE` — класс или ключевое слово скаляра, либо их список (`[User::class, 'null']`). PHPStan сам проверяет, что `TYPE` соответствует параметру `@extends` (D7). Никаких regex и имён функций в строках.
3. **Ошибка — сразу и громко.** Несуществующий класс в типе, чужой элемент, выход за границы — исключение с понятным сообщением (индекс/ключ, ожидаемый тип, фактический тип).
4. **Нет ArrayAccess.** Чтение — `get()`/`getOrNull()`. Запись через `[]` в неизменяемой коллекции была бы ловушкой.
5. **Один путь создания.** Конструктор `final`, все фабрики и операции идут через него, поэтому проверка типа и инвариантов не обходится ни одной операцией.
6. **Без runtime-зависимостей.**

## Иерархия

```
Collection<T>                   interface: Countable, IteratorAggregate, JsonSerializable
├── ListCollection<T>           interface: упорядоченная последовательность, ключи 0..n-1
│   └── ImmutableList<T>        readonly class, основа доменных списков
│       ├── IntList, FloatList  + sum/avg/min/max
│       └── StringList          + join
└── MapCollection<K, V>         interface: пары ключ → значение
    └── ImmutableMap<K, V>      readonly class, ключи любого типа без искажения

Type                            interface: accepts(mixed): bool, describe(): string
Hashable                        interface: identity(): int|string — для объектов-ключей Map
```

Имя `List` в PHP занято ключевым словом `list`, отсюда `ListCollection`/`ImmutableList`.

Set — во второй версии: сначала нужно устояться правилу идентичности объектов (`Hashable`), которое появится вместе с Map.

## Доменная коллекция

```php
/** @extends ImmutableList<User> */
final readonly class Users extends ImmutableList
{
    protected const TYPE = User::class;   // или [Cat::class, Dog::class], ['int', 'string'], [User::class, 'null']
}

$users = Users::of($alice, $bob);
$users = Users::fromIterable($repository->findAll());
Users::of($order);                    // InvalidElementType: Users[0] expects User, got Order
```

С инвариантом:

```php
/** @extends ImmutableList<OrderLine> */
final readonly class OrderLines extends ImmutableList
{
    protected const TYPE = OrderLine::class;

    /** @param list<OrderLine> $items */
    protected static function assertInvariants(array $items): void
    {
        if ($items === []) {
            throw new EmptyOrder();
        }
    }

    public function total(): Money
    {
        return $this->reduce(fn (Money $sum, OrderLine $l) => $sum->add($l->total()), Money::zero());
    }
}

$lines->filter(fn (OrderLine $l) => $l->isGift()); // может бросить EmptyOrder — инвариант проверяется всегда
```

Без подкласса, для быстрых случаев: `ImmutableList::of(1, 2, 3)` — у самого `ImmutableList` `TYPE = null`, проверки при выполнении нет, статически PHPStan выведет `ImmutableList<int>`. Нужна проверка при выполнении — объяви класс (или возьми `IntList`). Наследник без `TYPE` — `LogicException`.

## API

Актуальный список методов — в [README](../README.md). Отличия от первого черновика:

- изменяющие операции названы глаголами: `append`, `prepend`, `insert`, `replace`, `remove` (вместо `with`/`without` у списка); у Map остались `with`/`without`;
- `chunk()` возвращает `list<static>`, а не `ImmutableList<static>` (D13);
- статические фабрики выводят тип и для доменных, и для базовых коллекций (D11).

## Что выкидываем из 0.1

| Было | Почему уходит | Чем заменяется |
|---|---|---|
| Флаг `$immutable` | нарушает LSP: поведение зависит от флага | только неизменяемые классы |
| `ArrayAccess` | запись через `[]` неизбежно падает | `get()` / `with()` |
| Тип строкой: функция/класс/regex | три смысла у одной строки, отсюда баг с enum | класс или скаляр в `TYPE`, сверяется PHPStan |
| Mixed/Scalar/Number/Integer/Float/String/Boolean/Object-коллекции | дублируют дженерики | `ImmutableList` + `IntList`/`FloatList`/`StringList` |
| BackedEnum/IntBackedEnum/StringBackedEnum/UnitEnum-коллекции | два из четырёх были сломаны, в целом не нужны | `Type::instanceOf(MyEnum::class)` |
| CollectionCollection, SortCollection, ItemCollection, DTO `Sort`/`Item`, `SortTypeEnum` | частные случаи под старый проект | доменные коллекции пользователя |
| Статические `fromDiff`, `fromIntersect`, `fromMerge`, `fromMap`, `fromColumn`, `fromFill`… | смешивают создание и преобразование | методы экземпляра |
| `setKeyCase`, `getUpdatingIterator`, `fill`, `randomKey` | нишевые, без сценария | — |

## Качество

- PHPStan level max + `phpstan-strict-rules` + `phpstan-phpunit`; тесты типов дженериков через `assertType`; тест-фикстуры на D7: верные объявления `TYPE` без ошибок, неверные — с `classConstant.phpDocType`.
- PHP-CS-Fixer: `@PER-CS2.0`, `@PHP82Migration`, risky-правила, `declare(strict_types=1)`.
- PHPUnit 11, покрытие 100% строк; Infection (мутационное тестирование) с порогом MSI.
- GitHub Actions: матрица PHP 8.2–8.5, lowest/highest зависимости.
- Версия после переписывания — 1.0.0 (API несовместим с 0.1).

## Открытые вопросы

1. Нужен ли `Set` в 1.0 или хватит `unique()` + Map.
2. Ленивые последовательности (генераторы) — вне 1.0?
