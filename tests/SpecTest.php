<?php

declare(strict_types=1);

namespace PriceBee\Tests;

use League\OpenAPIValidation\PSR7\OperationAddress;
use League\OpenAPIValidation\PSR7\ValidatorBuilder;
use League\OpenAPIValidation\Schema\SchemaValidator;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

/**
 * The fixtures the client is tested on match openapi.yaml, the API's published spec (a copy of
 * https://pricebee.lt/api/v1/openapi.yaml, which PriceBee's own tests check the API against).
 */
final class SpecTest extends TestCase
{
    private const SPEC = __DIR__.'/../openapi.yaml';

    private function json(string $name): string
    {
        return (string) file_get_contents(__DIR__.'/fixtures/'.$name);
    }

    public function test_the_response_fixtures_match_the_spec(): void
    {
        $validator = (new ValidatorBuilder())->fromYamlFile(self::SPEC)->getResponseValidator();
        $headers = ['Content-Type' => 'application/json'];

        $validator->validate(new OperationAddress('/search', 'get'), new Response(200, $headers + ['X-Search-Limit' => '500', 'X-Search-Remaining' => '421'], $this->json('search.json')));
        $validator->validate(new OperationAddress('/competitor-prices', 'get'), new Response(200, $headers, $this->json('market-prices.json')));
        $validator->validate(new OperationAddress('/webhook', 'get'), new Response(200, $headers, $this->json('webhook-settings.json')));
        $validator->validate(new OperationAddress('/webhook', 'patch'), new Response(200, $headers, $this->json('webhook-settings.json')));
        $validator->validate(new OperationAddress('/offers/deactivate', 'post'), new Response(200, $headers, $this->json('offers-deactivate.json')));
        $validator->validate(new OperationAddress('/offers/activate', 'post'), new Response(200, $headers, $this->json('offers-activate.json')));
        $validator->validate(new OperationAddress('/feeds', 'get'), new Response(200, $headers, $this->json('feeds.json')));
        $validator->validate(new OperationAddress('/me', 'get'), new Response(200, $headers, $this->json('me.json')));
        $validator->validate(new OperationAddress('/search/insights', 'get'), new Response(200, $headers, $this->json('search-insights.json')));
        $validator->validate(new OperationAddress('/offers', 'get'), new Response(200, $headers, $this->json('offers.json')));
        $this->addToAssertionCount(10);
    }

    public function test_the_webhook_fixture_matches_the_spec(): void
    {
        $spec = (new ValidatorBuilder())->fromYamlFile(self::SPEC)->getResponseValidator()->getSchema();

        (new SchemaValidator())->validate(json_decode($this->json('webhook-delivery.json'), true), $spec->components->schemas['WebhookDelivery']);
        $this->addToAssertionCount(1);
    }
}
