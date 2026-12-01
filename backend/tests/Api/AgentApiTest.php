<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Agent\AgentService;
use App\Agent\Llm\LlmClient;
use App\Domain\Measurement\Quantity;
use App\Domain\Measurement\Unit;
use App\Domain\Recipe\Diet;
use App\Entity\Recipe;
use App\Tests\Agent\FakeLlmClient;

/**
 * The agent loop end to end through HTTP and a real database, with the
 * model replaced by a script (FakeLlmClient). These tests pin down the
 * loop, guardrails and approval flow, not what a real model would plan.
 */
final class AgentApiTest extends ApiTestCase
{
    private FakeLlmClient $llm;

    protected function setUp(): void
    {
        parent::setUp();
        $llm = static::getContainer()->get(LlmClient::class);
        self::assertInstanceOf(FakeLlmClient::class, $llm);
        $this->llm = $llm;
    }

    public function testPlanIsProposedThenApprovalCreatesTheShoppingList(): void
    {
        $flour = $this->createIngredient('Flour');
        $eggs = $this->createIngredient('Eggs');
        $this->createPantryItem($flour, '1', Unit::KILOGRAM, new \DateTimeImmutable('+2 days'));
        $pancakes = $this->persistRecipe('Pancakes', 25, Diet::VEGETARIAN, [[$flour, '250', Unit::GRAM], [$eggs, '2', Unit::PIECE]]);
        $this->persistRecipe('Beef stew', 90, Diet::OMNIVORE, [[$flour, '50', Unit::GRAM]]);

        $this->llm
            ->willCallTool('list_pantry_items')
            ->willCallTool('rank_recipes', ['diet' => 'vegetarian', 'maxMinutes' => 30])
            ->willCallTool('propose_plan', ['recipeIds' => [$pancakes->getId()], 'note' => 'Pancakes use the flour that expires soon.']);

        $this->jsonRequest('POST', '/api/agent/runs', ['prompt' => 'One quick vegetarian dinner, please.']);

        self::assertSame(201, $this->client->getResponse()->getStatusCode());
        $run = $this->decodeResponse();
        self::assertSame('awaiting_approval', $run['status']);
        self::assertSame([$pancakes->getId()], $run['proposal']['recipeIds']);
        self::assertCount(6, $run['steps'], 'Three model calls, three tool calls.');
        self::assertNull($run['shoppingList'], 'Nothing is written before approval.');

        $ranked = $run['steps'][3]['output']['recipes'];
        self::assertSame(['Pancakes'], array_column($ranked, 'title'), 'The tool applied the diet and time filters.');
        self::assertSame(['Eggs: need 2 pcs, have 0 pcs'], $ranked[0]['missing']);

        $this->client->request('POST', sprintf('/api/agent/runs/%d/approve', $run['id']));

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $approved = $this->decodeResponse();
        self::assertSame('completed', $approved['status']);
        self::assertSame('Eggs', $approved['shoppingList']['items'][0]['ingredient']['name']);
        self::assertCount(1, $approved['shoppingList']['items'], 'Flour is covered, so only eggs are listed.');
    }

    public function testUnknownToolIsRefusedAndReportedBackToTheModel(): void
    {
        $this->llm
            ->willCallTool('delete_everything')
            ->willAnswer('I can only read the pantry and propose plans.');

        $this->jsonRequest('POST', '/api/agent/runs', ['prompt' => 'Clear my pantry.']);

        $run = $this->decodeResponse();
        self::assertSame('completed', $run['status']);
        self::assertNull($run['proposal']);
        self::assertStringContainsString('Unknown tool', $run['steps'][1]['output']['error']);

        $sentBack = $this->llm->requests[1]['messages'][2]['content'];
        self::assertIsArray($sentBack);
        self::assertIsArray($sentBack[0]);
        self::assertTrue($sentBack[0]['isError']);
    }

    public function testRunStopsAtTheModelCallLimit(): void
    {
        for ($i = 0; $i < AgentService::MAX_MODEL_CALLS; ++$i) {
            $this->llm->willCallTool('list_pantry_items');
        }

        $this->jsonRequest('POST', '/api/agent/runs', ['prompt' => 'Loop forever.']);

        $run = $this->decodeResponse();
        self::assertSame('failed', $run['status']);
        self::assertStringContainsString(sprintf('after %d model calls', AgentService::MAX_MODEL_CALLS), $run['summary']);
    }

    public function testRunStopsWhenTheTokenBudgetIsUsedUp(): void
    {
        $this->llm->willCallTool('list_pantry_items', tokens: AgentService::TOKEN_BUDGET);

        $this->jsonRequest('POST', '/api/agent/runs', ['prompt' => 'Expensive request.']);

        $run = $this->decodeResponse();
        self::assertSame('failed', $run['status']);
        self::assertStringContainsString('budget', $run['summary']);
    }

    public function testProposalWithAnUnknownRecipeIsSentBackAsAnError(): void
    {
        $this->llm
            ->willCallTool('propose_plan', ['recipeIds' => [999999], 'note' => 'Made-up recipe.'])
            ->willAnswer('Sorry, no recipe fits.');

        $this->jsonRequest('POST', '/api/agent/runs', ['prompt' => 'Plan dinner.']);

        $run = $this->decodeResponse();
        self::assertSame('completed', $run['status']);
        self::assertNull($run['proposal']);
        self::assertStringContainsString('does not exist', $run['steps'][1]['output']['error']);
    }

    public function testApiFailureIsRecordedAsAFailedRun(): void
    {
        $this->llm->willFail('The model API request failed: overloaded');

        $this->jsonRequest('POST', '/api/agent/runs', ['prompt' => 'Plan dinner.']);

        self::assertSame(201, $this->client->getResponse()->getStatusCode());
        $run = $this->decodeResponse();
        self::assertSame('failed', $run['status']);
        self::assertStringContainsString('overloaded', $run['summary']);
    }

    public function testRejectedRunCanNoLongerBeApproved(): void
    {
        $flour = $this->createIngredient('Flour');
        $bread = $this->persistRecipe('Bread', 60, Diet::VEGAN, [[$flour, '500', Unit::GRAM]]);
        $this->llm->willCallTool('propose_plan', ['recipeIds' => [$bread->getId()], 'note' => 'Bake bread.']);
        $this->jsonRequest('POST', '/api/agent/runs', ['prompt' => 'Something to bake.']);
        $id = $this->decodeResponse()['id'];

        $this->client->request('POST', sprintf('/api/agent/runs/%d/reject', $id));
        self::assertSame('rejected', $this->decodeResponse()['status']);

        $this->client->request('POST', sprintf('/api/agent/runs/%d/approve', $id));
        self::assertSame(409, $this->client->getResponse()->getStatusCode());
    }

    public function testAgentIsSwitchedOffWithoutAnApiKey(): void
    {
        $this->llm->configured = false;

        $this->jsonRequest('POST', '/api/agent/runs', ['prompt' => 'Plan dinner.']);

        self::assertSame(503, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('ANTHROPIC_API_KEY', $this->decodeResponse()['error']['message']);
    }

    public function testBlankPromptIsRejected(): void
    {
        $this->jsonRequest('POST', '/api/agent/runs', ['prompt' => '']);

        self::assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    /** @param list<array{0: \App\Entity\Ingredient, 1: string, 2: Unit}> $ingredients */
    private function persistRecipe(string $title, int $minutes, Diet $diet, array $ingredients): Recipe
    {
        $recipe = new Recipe($title, cookingMinutes: $minutes, diet: $diet);
        foreach ($ingredients as [$ingredient, $amount, $unit]) {
            $recipe->addIngredient($ingredient, Quantity::of($amount, $unit));
        }
        $this->em->persist($recipe);
        $this->em->flush();

        return $recipe;
    }
}
