<?php

namespace Blutui\Canvas\Node;

use Twig\Node\Expression\GetAttrExpression;
use Twig\Node\Node;

class GetAttrNode extends GetAttrExpression
{
	public function __construct(array $nodes = [], array $attributes = [], int $lineno = 0, string $tag = null)
	{
		Node::__construct($nodes, $attributes, $lineno, $tag);
	}
}
