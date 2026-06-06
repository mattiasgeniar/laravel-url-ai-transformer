<?php

namespace Spatie\LaravelUrlAiTransformer\Tests\Transformers;

use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Text\Response;
use Prism\Prism\ValueObjects\Meta;
use Prism\Prism\ValueObjects\Usage;
use Spatie\LaravelUrlAiTransformer\Exceptions\InvalidTransformationResult;
use Spatie\LaravelUrlAiTransformer\Models\TransformationResult;
use Spatie\LaravelUrlAiTransformer\Transformers\LdJsonTransformer;

function fakePrismText(string $text): void
{
    Prism::fake([
        new Response(
            steps: collect(),
            text: $text,
            finishReason: FinishReason::Stop,
            toolCalls: [],
            toolResults: [],
            usage: new Usage(10, 20),
            meta: new Meta('1', 'gpt-4'),
            messages: collect(),
        ),
    ]);
}

function transformLdJson(): LdJsonTransformer
{
    $transformer = new LdJsonTransformer;

    $transformer->setTransformationProperties(
        'https://example.com',
        '<html lang=""><body><h1>Hello World</h1></body></html>',
        new TransformationResult
    );

    $transformer->transform();

    return $transformer;
}

it('can transform content to ld+json using prism', function () {
    fakePrismText('{"@context": "https://schema.org", "@type": "WebPage", "name": "Hello World"}');

    expect(transformLdJson()->transformationResult->result)
        ->toBe('{"@context": "https://schema.org", "@type": "WebPage", "name": "Hello World"}');
});

it('strips a markdown code fence the model wrapped around the json', function () {
    fakePrismText("```json\n{\"@context\": \"https://schema.org\", \"@type\": \"WebPage\"}\n```");

    expect(transformLdJson()->transformationResult->result)
        ->toBe('{"@context": "https://schema.org", "@type": "WebPage"}');
});

it('rejects output that is not valid json instead of storing it', function () {
    fakePrismText("{'@context': 'https://schema.org', '@type': 'WebPage'}");

    transformLdJson();
})->throws(InvalidTransformationResult::class);
