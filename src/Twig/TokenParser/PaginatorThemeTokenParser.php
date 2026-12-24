<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Twig\TokenParser;

use Leapt\CoreBundle\Twig\Node\PaginatorThemeNode;
use Twig\Node\Expression\ArrayExpression;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

class PaginatorThemeTokenParser extends AbstractTokenParser
{
    public function parse(Token $token): PaginatorThemeNode
    {
        $lineno = $token->getLine();
        $stream = $this->parser->getStream();

        $paginator = $this->parser->parseExpression();
        $only = false;

        if ($this->parser->getStream()->test(Token::NAME_TYPE, 'with')) {
            $this->parser->getStream()->next();
            $resources = $this->parser->parseExpression();

            if ($stream->nextIf(Token::NAME_TYPE, 'only')) {
                $only = true;
            }
        } else {
            $resources = new ArrayExpression([], $stream->getCurrent()->getLine());
            do {
                $resources->addElement($this->parser->parseExpression());
            } while (!$stream->test(Token::BLOCK_END_TYPE));
        }

        $stream->expect(Token::BLOCK_END_TYPE);

        return new PaginatorThemeNode($paginator, $resources, $lineno, $only);
    }

    public function getTag(): string
    {
        return 'paginator_theme';
    }
}
