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

    public ?Name $name = null;

    public function __construct(
        /** Offset of the CREATE keyword. */
        public int $start,
        /** What is being created. */
        public CreateKind $kind = CreateKind::Table,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering = new ParameterNumbering(),
    ) {}

    /** The name, which is set by the time any body is read. */
    public function name(): Name
    {
        $name = $this->name;
        \assert($name !== null);

        return $name;
    }
}
