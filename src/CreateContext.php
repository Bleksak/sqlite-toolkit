<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Name;

/** @internal */
final class CreateContext
{
    public bool $temp = false;

    public bool $unique = false;

    public bool $ifNotExists = false;

    public ?Name $db = null;

    public Name $name;

    public function __construct(
        public int $start,
        public CreateKind $kind = CreateKind::Table,
        public ParameterNumbering $numbering = new ParameterNumbering(),
    ) {}
}
