<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Name;

/**
 * The head of a CREATE statement: what is being created, its
 * modifiers, and its possibly database-qualified name. Everything
 * after the name differs per kind.
 *
 * @internal
 */
final class CreateContext
{
    public bool $temp = false;

    public bool $unique = false;

    public bool $ifNotExists = false;

    public ?Name $db = null;

    /**
     * The name of the object being created. Not nullable and not defaulted: it is
     * read only from states reached after it is set, and PHP will not
     * let it be read before then.
     */
    public Name $name;

    public function __construct(
        /** Offset of the CREATE keyword. */
        public int $start,
        /** What is being created. */
        public CreateKind $kind = CreateKind::Table,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering = new ParameterNumbering(),
    ) {}
}
