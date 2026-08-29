<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\Token;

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

        foreach (new Lexer($sql)->scan() as $chunk) {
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

        ExpressionOperator::release();
        ExpressionOperand::release();
        ExpressionName::release();

        return $nodes;
    }
}
