<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TriggerStatementStart implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $numbering = $this->trigger->create->numbering;

        return match ($token->kind) {
            Token::KIND_SELECT => new SelectCoreStart(
                new SelectContext($token->start, $numbering),
                $token->end,
            ),
            Token::KIND_VALUES => ValuesQueryHost::begin(
                $numbering,
                $token->start,
                $token->end,
            ),
            Token::KIND_INSERT => new InsertStart(
                new InsertContext($token->start, $numbering, inTrigger: true),
                $token->end,
            ),
            Token::KIND_REPLACE => new ReplaceStart(
                self::replaceContext($token, $numbering),
                $token->end,
            ),
            Token::KIND_UPDATE => new UpdateStart(
                new UpdateContext($token->start, $numbering, inTrigger: true),
                $token->end,
            ),
            Token::KIND_DELETE => new DeleteStart(
                new DeleteContext($token->start, $numbering, inTrigger: true),
                $token->end,
            ),
            default => throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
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
