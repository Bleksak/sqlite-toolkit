<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\DefaultConstraint;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\StringLiteral;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The DEFAULT of a column constraint has been consumed; a signed
 * term, a parenthesized expression, or a bare word is expected. A
 * bare word becomes a string value — "DEFAULT abc" is the string
 * "abc", not the column abc.
 */
final class ColumnDefault implements StateInterface
{
    public function __construct(
        /** Where the finished column goes. */
        public ColumnDefHostInterface $host,
        /** The column being read. */
        public ColumnDefContext $column,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where this constraint starts. */
        public int $constraintStart,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::LeftParen) {
            return new ExpressionOperand(
                new ExpressionStack($this->column->numbering),
                new ColumnDefaultHost(
                    $this->host,
                    $this->column,
                    $this->constraintStart,
                ),
                $token->end,
            );
        }

        if (
            $token->kind === TokenKind::Plus
            || $token->kind === TokenKind::Minus
        ) {
            return new ColumnDefaultSign(
                $this->host,
                $this->column,
                $token->end,
                $this->constraintStart,
                $token->kind === TokenKind::Minus
                    ? UnaryOperator::Minus
                    : UnaryOperator::Plus,
                $token->start,
            );
        }

        if (ExpressionTerm::isTerm($token->kind)) {
            $this->column->add(new DefaultConstraint(
                value: ExpressionTerm::of($token, $this->column->numbering),
                start: $this->constraintStart,
                end: $token->end,
            ));

            return new ColumnConstraints(
                $this->host,
                $this->column,
                $token->end,
            );
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        $this->column->add(new DefaultConstraint(
            value: new StringLiteral(
                value: $token->text,
                start: $token->start,
                end: $token->end,
            ),
            start: $this->constraintStart,
            end: $token->end,
        ));

        return new ColumnConstraints($this->host, $this->column, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
