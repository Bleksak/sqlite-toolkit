<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The trailing semicolon of a statement has been consumed; only
 * the end of input is expected. One parse reads one statement.
 */
final class StatementSemicolon implements StatementEndInterface
{
    public function __construct(
        /** The finished statement. */
        public AbstractAstNode&StatementInterface $statement,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        throw StateMachine::unexpected($token);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->statement;
    }
}
