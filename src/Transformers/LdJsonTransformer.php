<?php

namespace Spatie\LaravelUrlAiTransformer\Transformers;

use Illuminate\Support\Str;
use Prism\Prism\Facades\Prism;
use Spatie\LaravelUrlAiTransformer\Exceptions\InvalidTransformationResult;
use Spatie\LaravelUrlAiTransformer\Support\Config;

class LdJsonTransformer extends Transformer
{
    public function transform(): void
    {
        $response = Prism::text()
            ->using(Config::aiProvider(), Config::aiModel())
            ->withPrompt($this->getPrompt())
            ->asText();

        $json = $this->extractJson($response->text);

        if (! json_validate($json)) {
            throw InvalidTransformationResult::notValidJson($this->url);
        }

        $this->transformationResult->result = $json;
    }

    protected function extractJson(string $text): string
    {
        $text = trim($text);

        if (! str_starts_with($text, '```')) {
            return $text;
        }

        return Str::of($text)
            ->after("\n")
            ->beforeLast('```')
            ->trim()
            ->toString();
    }

    public function getPrompt(): string
    {
        return 'Summarize the following webpage to ld+json. Only return valid json, no backtick openings. Make the snippet as complete as possible. This is the content:'.Str::limit($this->urlContent, 6000);
    }
}
