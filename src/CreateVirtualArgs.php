<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The argument list of a CREATE VIRTUAL TABLE is open. The
 * arguments are opaque — the reference hands the raw text to the
 * module — so every token is kept as written until the parenthesis
 * that opened the list is closed again.
 */
final class CreateVirtualArgs implements StateInterface
{
    /** @param list<Token> $args */
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The module name. */
        public Name $module,
        /** The argument tokens read so far. */
        public array $args,
        /** How many parentheses are open. */
        public int $depth,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $depth = match ($token->kind) {
            TokenKind::LeftParen => $this->depth + 1,
            TokenKind::RightParen => $this->depth - 1,
            default => $this->depth,
        };

        if ($depth === 0) {
            return new CreateVirtualComplete(
                $this->context,
                $token->end,
                $this->module,
                $this->args,
            );
        }

        return new self(
            $this->context,
            $token->end,
            $this->module,
            [...$this->args, $token],
            $depth,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
