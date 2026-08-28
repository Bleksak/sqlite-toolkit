<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\Vacuum;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api VACUUM has been consumed; the database name, INTO, the
 * trailing semicolon, or the end of input is expected.
 */
final class VacuumStart extends AbstractStatement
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

        if ($token->kind === TokenKind::Into) {
            return VacuumIntoHost::begin($this->start, null, $token->end);
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new VacuumDatabase(
            $this->start,
            $token->end,
            ExpressionPath::name($token),
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Vacuum(
            db: null,
            into: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
