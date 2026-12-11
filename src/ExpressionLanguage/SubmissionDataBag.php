<?php

declare(strict_types=1);

namespace Oneup\ContaoFormBundle\ExpressionLanguage;

final class SubmissionDataBag extends \ArrayObject
{
    public function __construct(array $data)
    {
        parent::__construct($data, \ArrayObject::ARRAY_AS_PROPS);
    }

    public function offsetGet(mixed $key): mixed
    {
        return $this->offsetExists($key) ? parent::offsetGet($key) : null;
    }
}
