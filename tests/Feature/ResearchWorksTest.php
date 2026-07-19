<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OwnCloudService;
use Mockery;
use Tests\TestCase;

class ResearchWorksTest extends TestCase
{
    public function test_research_page_can_show_search_results(): void
    {
        $service = Mockery::mock(OwnCloudService::class);
        $service->shouldReceive('search')
            ->once()
            ->with('TCC', 'Documents')
            ->andReturn([
                [
                    'name' => 'TCC-2024.pdf',
                    'path' => 'Documents/2024/TCC-2024.pdf',
                    'type' => 'file',
                ],
            ]);

        $this->app->instance(OwnCloudService::class, $service);

        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/pesquisas?q=TCC');

        $response->assertOk();
        $response->assertSee('TCC-2024.pdf');
        $response->assertSee('Resultados da busca');
    }

    public function test_search_recurses_into_subfolders(): void
    {
        $service = new class extends OwnCloudService
        {
            protected function listFolder(string $folder = 'Documents'): array
            {
                return match ($folder) {
                    'Documents' => [
                        [
                            'name' => 'Projetos',
                            'path' => 'Documents/Projetos',
                            'type' => 'folder',
                        ],
                    ],
                    'Documents/Projetos' => [
                        [
                            'name' => 'TCC-2024.pdf',
                            'path' => 'Documents/Projetos/TCC-2024.pdf',
                            'type' => 'file',
                        ],
                    ],
                    default => [],
                };
            }
        };

        $results = $service->search('TCC', 'Documents');

        $this->assertCount(1, $results);
        $this->assertSame('TCC-2024.pdf', $results[0]['name']);
    }
}
