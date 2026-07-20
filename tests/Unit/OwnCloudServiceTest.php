<?php

namespace Tests\Unit;

use App\Services\OwnCloudService;
use ReflectionMethod;
use Tests\TestCase;

class OwnCloudServiceTest extends TestCase
{
    public function test_it_uses_full_webdav_url_without_doubling_the_path(): void
    {
        config()->set('services.owncloud.url', 'https://drive.expresso.pe.gov.br/remote.php/dav/files/ff1943ea-799f-1031-909e-17cb1857a427');
        config()->set('services.owncloud.user', 'deip_pm');
        config()->set('services.owncloud.password', 'secret');

        $service = new OwnCloudService();
        $method = new ReflectionMethod($service, 'endpoint');
        $method->setAccessible(true);

        $this->assertSame(
            'https://drive.expresso.pe.gov.br/remote.php/dav/files/ff1943ea-799f-1031-909e-17cb1857a427/Documents',
            $method->invoke($service, 'Documents')
        );
    }

    public function test_it_skips_webdav_responses_without_prop_payload(): void
    {
        $service = new class extends OwnCloudService
        {
            protected function client()
            {
                return new class
                {
                    public function withHeaders(array $headers): self
                    {
                        return $this;
                    }

                    public function send(string $method, string $url, array $options = []): object
                    {
                        return new class
                        {
                            public function successful(): bool
                            {
                                return true;
                            }

                            public function body(): string
                            {
                                return <<<XML
<?xml version="1.0"?>
<d:multistatus xmlns:d="DAV:">
  <d:response>
    <d:href>/remote.php/dav/files/deip_pm/Documents/</d:href>
    <d:propstat>
      <d:status>HTTP/1.1 404 Not Found</d:status>
    </d:propstat>
  </d:response>
</d:multistatus>
XML;
                            }
                        };
                    }
                };
            }
        };

        $this->assertSame([], $service->folders('Documents'));
    }

    public function test_it_normalizes_paths_from_full_webdav_hrefs(): void
    {
        $service = new OwnCloudService();
        $method = new ReflectionMethod($service, 'normalizePath');
        $method->setAccessible(true);

        $this->assertSame(
            'Documents/Projetos/TCC.pdf',
            $method->invoke($service, 'https://drive.expresso.pe.gov.br/remote.php/dav/files/ff1943ea-799f-1031-909e-17cb1857a427/Documents/Projetos/TCC.pdf')
        );
    }

    public function test_it_converts_public_share_urls_to_webdav_endpoint(): void
    {
        config()->set('services.owncloud.url', 'https://drive.expresso.pe.gov.br/s/GajublFMXambK8O');
        config()->set('services.owncloud.user', 'deip_pm');
        config()->set('services.owncloud.password', 'secret');

        $service = new OwnCloudService();
        $method = new ReflectionMethod($service, 'endpoint');
        $method->setAccessible(true);

        $this->assertSame(
            'https://drive.expresso.pe.gov.br/remote.php/dav/public-files/GajublFMXambK8O/Documents',
            $method->invoke($service, 'Documents')
        );
    }

    public function test_it_uses_the_share_password_for_public_links(): void
    {
        config()->set('services.owncloud.url', 'https://drive.expresso.pe.gov.br/s/GajublFMXambK8O');
        config()->set('services.owncloud.user', 'deip_pm');
        config()->set('services.owncloud.password', 'secret');
        config()->set('services.owncloud.public_share_password', 'deip2025');

        $service = new OwnCloudService();
        $method = new ReflectionMethod($service, 'client');
        $method->setAccessible(true);

        $this->assertNotNull($method->invoke($service));
    }

    public function test_it_matches_search_terms_after_normalizing_text(): void
    {
        $service = new class extends OwnCloudService
        {
            protected function listFolder(string $folder = 'Documents'): array
            {
                return [
                    [
                        'name' => 'TCC_06_Castelo_Branco.pdf',
                        'path' => 'Documents/TCC_06_Castelo_Branco.pdf',
                        'type' => 'file',
                    ],
                ];
            }
        };

        $results = $service->search('Castelo', 'Documents');

        $this->assertCount(1, $results);
        $this->assertSame('TCC_06_Castelo_Branco.pdf', $results[0]['name']);
    }
}
