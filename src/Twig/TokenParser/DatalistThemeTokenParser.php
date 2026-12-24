<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Twig\TokenParser;

use Leapt\CoreBundle\Twig\Node\DatalistThemeNode;
use Twig\Node\Expression\ArrayExpression;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

final class DatalistThemeTokenParser extends AbstractTokenParser
{
    public function parse(Token $token): DatalistThemeNode
    {
        $lineno = $token->getLine();
        $stream = $this->parser->getStream();

        $datalist = $this->parser->parseExpression();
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

        return new DatalistThemeNode($datalist, $resources, $lineno, $only);
    }

    public function getTag(): string
    {
        return 'datalist_theme';
    }
}
