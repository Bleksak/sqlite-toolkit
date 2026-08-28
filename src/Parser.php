<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\TokenStream;

/**
 * Drives the parse: asks the token stream for tokens, feeds each one
 * to the state machine, and returns the AST after the last token.
 */
final class Parser
{
    /**
     * Parses SQL — a statement or a bare expression — and returns
     * the AST.
     *
     * @throws ParseError
     */
    public function parse(string $sql): AbstractAstNode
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
}
