<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Import;

use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\ImmutableList;
use InvalidArgumentException;

final readonly class Contact
{
    public function __construct(public string $name, public string $email)
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException(\sprintf('"%s" is not an email.', $email));
        }
    }
}

/**
 * @extends ImmutableList<Contact>
 */
final readonly class Contacts extends ImmutableList
{
    protected const TYPE = Contact::class;
}

final readonly class ImportError
{
    public function __construct(public int $line, public string $message) {}
}

/**
 * @extends ImmutableList<ImportError>
 */
final readonly class ImportErrors extends ImmutableList
{
    protected const TYPE = ImportError::class;
}

final readonly class ImportResult
{
    public function __construct(public Contacts $contacts, public ImportErrors $errors) {}
}

final class ContactImporter
{
    /**
     * @param iterable<int, string> $lines CSV lines "name,email", keyed by line number
     */
    public function import(iterable $lines): ImportResult
    {
        $contacts = Contacts::builder();
        $errors = ImportErrors::builder();

        foreach ($lines as $number => $line) {
            $fields = str_getcsv($line, ',', '"', '');

            if (\count($fields) !== 2) {
                $errors->add(new ImportError($number, 'Expected 2 fields.'));

                continue;
            }

            try {
                $contacts->add(new Contact((string) $fields[0], (string) $fields[1]));
            } catch (InvalidArgumentException $e) {
                $errors->add(new ImportError($number, $e->getMessage()));
            }
        }

        return new ImportResult($contacts->build(), $errors->build());
    }
}

/**
 * Builder errors carry the position in the builder, which a caller can map back to its own data.
 */
function firstInvalidPosition(callable $build): ?string
{
    try {
        $build();
    } catch (InvalidElementType $e) {
        return $e->getMessage();
    }

    return null;
}
