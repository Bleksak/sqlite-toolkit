<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A table option is expected: STRICT, or WITHOUT ROWID.
 */
final class CreateTableOption implements StateInterface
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
        if ($token->kind === TokenKind::Without) {
            return new CreateTableWithout($this->body, $token->end);
        }

        if ($token->kind->isName() && $token->word() === 'strict') {
            $this->body->options[] = $token->word();

            return new CreateTableOptions($this->body, $token->end);
        }

        throw new ParseError(
            \sprintf('unknown table option: %s', $token->text),
            $token->start,
            $token->text,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
