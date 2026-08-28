<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The dot of a database-qualified target table has been consumed;
 * the table name is expected.
 */
final class TargetTableDot implements StateInterface
{
    public function __construct(
        /** Where the finished target goes. */
        public TargetTableHostInterface $host,
        /** The target read so far, its name still the database. */
        public TargetTableContext $target,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new TargetTableNamed(
            $this->host,
            $this->target->withDatabase(
                ExpressionPath::name($token),
                $token->end,
            ),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->target->end);
    }
}
