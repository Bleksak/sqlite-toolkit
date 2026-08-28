<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api An item of a comma-separated expression list is complete; the
 * comma before the next one or the end of the list is expected.
 */
final class ExpressionListItem implements StateInterface
{
    /** @param list<AbstractExpr> $items */
    public function __construct(
        /** Where the finished list goes. */
        public ExpressionListHostInterface $host,
        /** The items completed so far, this one included. */
        public array $items,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return ExpressionListItemHost::begin(
                $this->host,
                $this->items,
                $this->numbering,
                $token->end,
            );
        }

        return $this->finished()->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->finished()->build($temporaryAst);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeExpressionList($this->items);
    }
}
