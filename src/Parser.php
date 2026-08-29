<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Lexer;

/** @api */
final class Parser implements ParserInterface
{
    /**
     * @return list<AbstractAstNode>
     * @throws ParseError
     */
    #[\Override]
    public function parse(string $sql): array
    {
        $nodes = [];
        /** @var StateInterface $state */
        $state = new EmptyQuery();

        foreach (new Lexer($sql)->tokenChunks() as $chunk) {
            foreach ($chunk as $token) {
                if ($token->kind !== TokenKind::Semicolon) {
                    $state = $state->next($token);

                    continue;
                }

                if ($state instanceof EmptyQuery) {
                    continue;
                }

                $state = $state->next($token);

                if (!$state instanceof StatementEndInterface) {
                    continue;
                }

                $nodes[] = $state->build();
                $state = new EmptyQuery();
            }
        }

        if (!$state instanceof EmptyQuery) {
            $nodes[] = $state->build();
        }

        return $nodes;
    }
}
