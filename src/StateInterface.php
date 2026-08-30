<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;

/** @api */
interface StateInterface
{
    /** @throws ParseError */
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface;

    /** @throws ParseError */
    public function build(): AbstractAstNode;
}
