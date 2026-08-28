<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\TokenStream;

/**
 * @api Drives the parse: asks the token stream for tokens, feeds each
 * one to the state machine, and returns the AST after the last token.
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

    /**
     * Parses a script of semicolon-separated statements.
     *
     * Each statement is read by a machine of its own, started again
     * once the previous one has consumed its terminating semicolon.
     * Empty statements are skipped, and the last one need not be
     * terminated. Unlike parse(), a script holds statements only — a
     * bare expression is a syntax error.
     *
     * @return list<AbstractAstNode&StatementInterface>
     *
     * @throws ParseError
     */
    public function parseScript(string $sql): array
    {
        $stream = new TokenStream(new Lexer($sql)->tokens(), \strlen($sql));

        $statements = [];
        $machine = new StateMachine();
        $started = false;

        for (
            $token = $stream->current();
            $token !== null;
            $token = $stream->next()
        ) {
            if (!$started && $token->kind === TokenKind::Semicolon) {
                continue;
            }

            $machine->accept($token);

            if (!$machine->terminated()) {
                $started = true;

                continue;
            }

            $statements[] = self::statement($machine->build(), $token->start);
            $machine = new StateMachine();
            $started = false;
        }

        if ($started) {
            $statements[] = self::statement($machine->build(), \strlen($sql));
        }

        return $statements;
    }

    /** One element of a script, which is always a statement. */
    private static function statement(
        AbstractAstNode $node,
        int $offset,
    ): AbstractAstNode&StatementInterface {
        if (!$node instanceof StatementInterface) {
            throw new ParseError(
                'a script holds statements, not expressions',
                $offset,
            );
        }

        return $node;
    }
}
