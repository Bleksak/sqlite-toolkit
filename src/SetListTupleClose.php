<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The column list of a tuple assignment is closed; "=" is
 * expected.
 */
final class SetListTupleClose implements StateInterface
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
        /** Offset where this item starts. */
        public int $itemStart,
        /** @var list<Name> The columns being assigned. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Equal) {
            throw StateMachine::unexpected($token);
        }

        return SetListValueHost::begin(
            $this->host,
            $this->numbering,
            $this->sets,
            $this->itemStart,
            $this->columns,
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
