<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A CREATE TABLE body entry is expected: a column definition, or
 * a table constraint once the columns are done.
 */
final class CreateTableColumns implements StateInterface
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
        $constraint = TableConstraint::next($this->body, $token);

        if ($constraint !== null) {
            return $constraint;
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new TypeNameStart(
            new CreateTableColumnHost(
                $this->body,
                new ColumnDefContext(
                    ExpressionPath::name($token),
                    $this->body->create->numbering,
                ),
            ),
            new TypeNameContext($token->end, end: $token->end),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
