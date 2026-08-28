<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A statement of a trigger body is expected. Only four kinds may
 * appear there, and they are restricted: no index hint on UPDATE or
 * DELETE, and no DEFAULT VALUES source on INSERT.
 */
final class TriggerStatementStart implements StateInterface
{
    public function __construct(
        /** The trigger read so far. */
        public TriggerContext $trigger,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $numbering = $this->trigger->create->numbering;

        return match ($token->kind) {
            TokenKind::Select => new SelectCoreStart(
                new SelectContext($token->start, $numbering),
                $token->end,
            ),
            TokenKind::Values => ValuesQueryHost::begin(
                $numbering,
                $token->start,
                $token->end,
            ),
            TokenKind::Insert => new InsertStart(
                new InsertContext($token->start, $numbering, inTrigger: true),
                $token->end,
            ),
            TokenKind::Replace => new ReplaceStart(
                self::replaceContext($token, $numbering),
                $token->end,
            ),
            TokenKind::Update => new UpdateStart(
                new UpdateContext($token->start, $numbering, inTrigger: true),
                $token->end,
            ),
            TokenKind::Delete => new DeleteStart(
                new DeleteContext($token->start, $numbering, inTrigger: true),
                $token->end,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }

    private static function replaceContext(
        Token $token,
        ParameterNumbering $numbering,
    ): InsertContext {
        $context = new InsertContext(
            $token->start,
            $numbering,
            inTrigger: true,
        );
        $context->policy = new ConflictPolicy(
            kind: ConflictPolicyKind::Replace,
            start: $token->start,
            end: $token->end,
        );

        return $context;
    }
}
