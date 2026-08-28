<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The name of a CREATE VIEW has been consumed; its column list or
 * AS is expected.
 */
final class CreateViewStart implements StateInterface
{
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** @var list<Name> The view column names. */
        public array $columns = [],
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen) {
            return new CreateViewColumns(
                $this->context,
                $token->end,
                $this->columns,
            );
        }

        if ($token->kind !== TokenKind::As) {
            throw StateMachine::unexpected($token);
        }

        return NestedSelect::begin(
            new CreateViewHost($this->context, $this->columns),
            $this->context->numbering,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
