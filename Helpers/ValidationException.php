<?php
namespace Inventory\Helpers;

class ValidationException extends \RuntimeException
{
    /** @var string[] */
    public array $errors;

    public function __construct(array $errors)
    {
        parent::__construct(implode(' ', $errors));
        $this->errors = $errors;
    }
}
