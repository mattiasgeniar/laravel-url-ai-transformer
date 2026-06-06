<?php

namespace Spatie\LaravelUrlAiTransformer\Exceptions;

use Exception;

class InvalidTransformationResult extends Exception
{
    public static function notValidJson(string $url): static
    {
        return new static("The AI transformation for [{$url}] did not return valid JSON.");
    }
}
