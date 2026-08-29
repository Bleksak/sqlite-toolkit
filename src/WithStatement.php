<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class WithStatement
{
    private function __construct() {}

    public static function of(CteContext $context, Token $token): StateInterface
    {
        return match ($token->kind) {
            Token::KIND_SELECT => new SelectCoreStart(
                self::selectContext($context),
                $token->end,
            ),
            Token::KIND_INSERT => new InsertStart(
                self::insertContext($context),
                $token->end,
            ),
            Token::KIND_REPLACE => new ReplaceStart(
                self::replaceContext($context, $token),
                $token->end,
            ),
            Token::KIND_UPDATE => new UpdateStart(
                self::updateContext($context),
                $token->end,
            ),
            Token::KIND_DELETE => new DeleteStart(
                self::deleteContext($context),
                $token->end,
            ),
            default => throw ParseError::unexpected($token),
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
