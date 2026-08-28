<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\TokenStream;

/**
 * Drives the parse: asks the token stream for tokens, feeds each one
 * to the state machine, and returns the AST after the last token.
 */
final class Parser
{
    /**
     * Parses a single statement. The trailing semicolon is optional.
     *
     * @throws ParseError
     */
    public function parseStatement(string $sql): StatementInterface
    {
        $stream = new TokenStream(new Lexer($sql)->tokens(), \strlen($sql));

        $machine = new StateMachine();

        $token = $stream->current();

        while ($token !== null) {
            $machine->accept($token);
            $token = $stream->next();
        }

        return $machine->build();
    }

    /**
     * Parses a single expression without a surrounding statement.
     *
     * @throws ParseError
     */
    public function parseExpression(string $sql): AbstractExpr
    {
        throw new \LogicException('not implemented yet');
    }
}
