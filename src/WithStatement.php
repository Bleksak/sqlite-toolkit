<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The statement a WITH clause belongs to. Only the four data
 * statements take one.
 *
 * @internal
 */
final class WithStatement
{
    private function __construct() {}

    /** The state that reads the statement after the WITH clause. */
    public static function of(CteContext $context, Token $token): StateInterface
    {
        return match ($token->kind) {
            TokenKind::Select => new SelectCoreStart(
                self::selectContext($context),
                $token->end,
            ),
            TokenKind::Insert => new InsertStart(
                self::insertContext($context),
                $token->end,
            ),
            TokenKind::Replace => new ReplaceStart(
                self::replaceContext($context, $token),
                $token->end,
            ),
            TokenKind::Update => new UpdateStart(
                self::updateContext($context),
                $token->end,
            ),
            TokenKind::Delete => new DeleteStart(
                self::deleteContext($context),
                $token->end,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }

    private static function selectContext(CteContext $context): SelectContext
    {
        $select = new SelectContext($context->start, $context->numbering);
        $select->ctes = $context->ctes;
        $select->recursive = $context->recursive;

        return $select;
    }

    private static function insertContext(CteContext $context): InsertContext
    {
        return new InsertContext(
            $context->start,
            $context->numbering,
            $context->ctes,
            $context->recursive,
        );
    }

    private static function replaceContext(
        CteContext $context,
        Token $token,
    ): InsertContext {
        $insert = self::insertContext($context);
        $insert->policy = new ConflictPolicy(
            kind: ConflictPolicyKind::Replace,
            start: $token->start,
            end: $token->end,
        );

        return $insert;
    }

    private static function updateContext(CteContext $context): UpdateContext
    {
        return new UpdateContext(
            $context->start,
            $context->numbering,
            $context->ctes,
            $context->recursive,
        );
    }

    private static function deleteContext(CteContext $context): DeleteContext
    {
        return new DeleteContext(
            $context->start,
            $context->numbering,
            $context->ctes,
            $context->recursive,
        );
    }
}
