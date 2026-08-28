<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The WITHOUT of a table option has been consumed; ROWID is
 * expected.
 */
final class CreateTableWithout implements StateInterface
{
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName() || $token->word() !== 'rowid') {
            throw new ParseError(
                \sprintf('unknown table option: %s', $token->text),
                $token->start,
                $token->text,
            );
        }

        $this->body->options[] = 'without rowid';

        return new CreateTableOptions($this->body, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
