<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\CreateView;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The select of a CREATE VIEW has been consumed; the trailing
 * semicolon or the end of input is expected.
 */
final class CreateViewComplete extends AbstractStatement
{
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** @var list<Name> The view column names. */
        public array $columns,
        /** The view select. */
        public Select $select,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Semicolon) {
            throw StateMachine::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new CreateView(
            db: $this->context->db,
            name: $this->context->name(),
            temp: $this->context->temp,
            ifNotExists: $this->context->ifNotExists,
            columns: $this->columns,
            select: $this->select,
            start: $this->context->start,
            end: $this->end,
        );
    }
}
