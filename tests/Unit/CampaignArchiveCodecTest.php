<?php

namespace Tests\Unit;

use App\Services\CampaignArchiveCodec;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class CampaignArchiveCodecTest extends TestCase
{
    private string $path;

    private ?Container $previousFacadeApplication;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = tempnam(sys_get_temp_dir(), 'freecast-archive-');
        $this->previousFacadeApplication = Facade::getFacadeApplication();
        $container = new Container;
        $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'pt_BR')));
        Facade::clearResolvedInstance('validator');
        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        unlink($this->path);
        Facade::clearResolvedInstance('validator');
        Facade::setFacadeApplication($this->previousFacadeApplication);

        parent::tearDown();
    }

    public function test_round_trips_versioned_campaign_and_binary_media(): void
    {
        $codec = new CampaignArchiveCodec;
        $campaign = ['name' => 'Crônicas do Luar', 'characters' => [['name' => 'Íris']]];
        $assets = ['assets/42' => "o\0\xff\x01", 'assets/17' => 'imagem'];

        $codec->write($this->path, $campaign, $assets);

        self::assertSame(['campaign' => $campaign, 'assets' => $assets], $codec->read($this->path));
    }

    public function test_rejects_media_with_mismatched_checksum(): void
    {
        $codec = new CampaignArchiveCodec;
        $codec->write($this->path, ['name' => 'Campanha'], ['assets/42' => 'original']);

        $archive = new ZipArchive;
        self::assertTrue($archive->open($this->path));
        self::assertTrue($archive->addFromString('assets/42', 'alterado'));
        self::assertTrue($archive->close());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('O conteúdo do pacote não corresponde à soma de verificação.');
        $codec->read($this->path);
    }

    #[DataProvider('invalidEntries')]
    public function test_rejects_invalid_zip_entries(string $name): void
    {
        $codec = new CampaignArchiveCodec;
        $codec->write($this->path, ['name' => 'Campanha'], []);

        $archive = new ZipArchive;
        self::assertTrue($archive->open($this->path));
        self::assertTrue($archive->addFromString($name, 'fixture'));
        if ($name === 'assets/42') {
            self::assertTrue($archive->setExternalAttributesName($name, ZipArchive::OPSYS_UNIX, 0120777 << 16));
        }
        self::assertTrue($archive->close());

        $this->expectException(ValidationException::class);
        $codec->read($this->path);
    }

    public static function invalidEntries(): array
    {
        return [
            'entrada extra' => ['extra.json'],
            'caminho não canônico' => ['assets/./42'],
            'separador não canônico' => ['assets\42'],
            'entrada simbólica' => ['assets/42'],
        ];
    }

    public function test_rejects_unknown_version_even_with_valid_checksum(): void
    {
        $manifest = '{"format":"freecast/campaign","version":2}';
        $campaign = '{"name":"Campanha"}';
        $this->writeRawArchive([
            'manifest.json' => $manifest,
            'campaign.json' => $campaign,
            'checksums.json' => json_encode([
                'manifest.json' => hash('sha256', $manifest),
                'campaign.json' => hash('sha256', $campaign),
            ], JSON_THROW_ON_ERROR),
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('O formato ou a versão do pacote de campanha não é compatível.');
        (new CampaignArchiveCodec)->read($this->path);
    }

    public function test_rejects_compressed_json_above_uncompressed_limit(): void
    {
        $this->writeRawArchive([
            'manifest.json' => '{}',
            'checksums.json' => '{}',
            'campaign.json' => '"'.str_repeat('a', CampaignArchiveCodec::MAX_CAMPAIGN_BYTES).'"',
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('O conteúdo do pacote excede os limites de tamanho ou contém uma entrada vazia.');
        (new CampaignArchiveCodec)->read($this->path);
    }

    private function writeRawArchive(array $entries): void
    {
        $archive = new ZipArchive;
        self::assertTrue($archive->open($this->path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        foreach ($entries as $name => $content) {
            self::assertTrue($archive->addFromString($name, $content));
        }
        self::assertTrue($archive->close());
    }
}
