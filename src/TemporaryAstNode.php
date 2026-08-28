<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A node of the in-progress AST. The tree of these nodes is
 * the actual shape of the statement; build() finalizes it into the
 * AST.
 */
final class TemporaryAstNode
{
    /**
     * The children of this node, in source order: raw tokens and
     * completed sub-nodes.
     *
     * @var list<Token|self>
     */
    public array $children = [];
}
