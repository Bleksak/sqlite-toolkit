<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api NULLS has been consumed; FIRST or LAST is expected.
 */
final class SortItemNulls extends AbstractSortItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::First => new SortItemDone(
                $this->host,
                $this->items,
                $this->numbering,
                $this->withNulls(SortNulls::First, $token),
            ),
            TokenKind::Last => new SortItemDone(
                $this->host,
                $this->items,
                $this->numbering,
                $this->withNulls(SortNulls::Last, $token),
            ),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->item->end);
    }
}
