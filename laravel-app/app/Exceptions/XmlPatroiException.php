<?php

namespace App\Exceptions;

use Exception;

class XmlPatroiException extends Exception
{
    public function __construct(
        public readonly string $eremua,
        public readonly string $balioa,
    ) {
        parent::__construct("XML baliogabea — '{$eremua}' eremua ez du patroia betetzen: [{$balioa}]");
    }
}
