<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Lexer;
use Bleksak\SqliteToolkit\Lexer\Token;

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

        $lexer = new Lexer($sql);

        while (($chunk = $lexer->nextChunk()) !== null) {
            $kinds = $chunk->kinds;
            $texts = $chunk->texts;
            $starts = $chunk->starts;
            $ends = $chunk->ends;

            for ($i = 0, $n = $chunk->count; $i < $n; $i++) {
                $kind = $kinds[$i];

                if ($kind !== Token::KIND_SEMICOLON) {
                    $state = $state->next(
                        $kind,
                        $texts[$i],
                        $starts[$i],
                        $ends[$i],
                    );

                    continue;
                }

                if ($state instanceof EmptyQuery) {
                    continue;
                }

                $state = $state->next(
                    $kind,
                    $texts[$i],
                    $starts[$i],
                    $ends[$i],
                );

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

        ExpressionState::release();

        return $nodes;
    }
}
