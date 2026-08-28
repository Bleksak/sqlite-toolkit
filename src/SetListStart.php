<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SET, or the comma after an item, has been consumed; the next
 * item is expected: a column name or a parenthesized column list.
 */
final class SetListStart implements StateInterface
{
    public function __construct(
        /** Where the finished list goes. */
        public SetListHostInterface $host,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** Offset just after the last consumed token. */
        public int $end,
        /** @var list<SetItem> The items completed so far. */
        public array $sets,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen) {
            return new SetListTuple(
                $this->host,
                $this->numbering,
                $token->end,
                $this->sets,
                $token->start,
                [],
            );
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new SetListColumn(
            $this->host,
            $this->numbering,
            $token->end,
            $this->sets,
            $token->start,
            [ExpressionPath::name($token)],
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
