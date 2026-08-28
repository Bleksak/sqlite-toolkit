<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Commit;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api COMMIT TRANSACTION has been consumed; the transaction name,
 * the trailing semicolon, or the end of input is expected.
 */
final class CommitTransaction extends AbstractStatement
{
    public function __construct(
        /** Offset of the first keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Semicolon) {
            return $this->semicolon();
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new CommitNamed(
            $this->start,
            $token->end,
            ExpressionPath::name($token),
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Commit(name: null, start: $this->start, end: $this->end);
    }
}
