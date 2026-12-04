<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;
use ZipArchive;

final class CampaignArchiveCodec
{
    public const VERSION = 1;

    public const MAX_ARCHIVE_BYTES = 28 * 1024 * 1024;

    public const MAX_TOTAL_BYTES = 48 * 1024 * 1024;

    public const MAX_ASSET_BYTES = 20 * 1024 * 1024;

    public const MAX_ASSETS = 250;

    public const MAX_CAMPAIGN_BYTES = 4 * 1024 * 1024;

    private const FORMAT = 'freecast/campaign';

    private const COMPATIBLE_FREECAST = 'cycle-7';

    private const DATE_FORMAT = 'Y-m-d\TH:i:s\Z';

    private const CONTROL_LIMITS = [
        'manifest.json' => 4096,
        'campaign.json' => self::MAX_CAMPAIGN_BYTES,
        'checksums.json' => 32768,
    ];

    private const JSON_DEPTH = 64;

    /** @param array<string, string> $assets */
    public function write(string $destination, array $campaign, array $assets): void
    {
        $entries = [
            'manifest.json' => $this->encode([
                'format' => self::FORMAT,
                'version' => self::VERSION,
                'exported_at' => gmdate(self::DATE_FORMAT),
                'compatible_freecast' => self::COMPATIBLE_FREECAST,
            ]),
            'campaign.json' => $this->encode($campaign),
        ];

        if (count($assets) > self::MAX_ASSETS) {
            $this->invalid('A campanha contém mídias demais para exportar em um único pacote.');
        }

        foreach ($assets as $name => $bytes) {
            if (! is_string($name) || ! $this->isAssetName($name) || ! is_string($bytes)) {
                throw new RuntimeException('A campanha contém uma mídia sem representação válida no pacote.');
            }
            $entries[$name] = $bytes;
        }

        $entries['checksums.json'] = $this->encode(array_map(
            static fn (string $bytes): string => hash('sha256', $bytes),
            $entries,
        ));

        $total = 0;
        foreach ($entries as $name => $bytes) {
            $this->checkSize($name, strlen($bytes), $total);
            $total += strlen($bytes);
        }

        $archive = new ZipArchive;
        if ($archive->open($destination, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível criar o pacote de campanha.');
        }

        foreach ($entries as $name => $bytes) {
            if (! $archive->addFromString($name, $bytes)) {
                $archive->unchangeAll();
                $archive->close();
                throw new RuntimeException('Não foi possível gravar o conteúdo do pacote de campanha.');
            }
        }

        if (! @$archive->close()) {
            throw new RuntimeException('Não foi possível finalizar o pacote de campanha.');
        }
        clearstatcache(true, $destination);
        if (filesize($destination) > self::MAX_ARCHIVE_BYTES) {
            $this->invalid('O pacote excede o limite de 28 MiB.');
        }
    }

    /** @return array{campaign: array, assets: array<string, string>} */
    public function read(string $source): array
    {
        $size = @filesize($source);
        if ($size === false || $size === 0 || $size > self::MAX_ARCHIVE_BYTES) {
            $this->invalid('O tamanho do pacote de campanha é inválido.');
        }

        $archive = new ZipArchive;
        if (@$archive->open($source, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            $this->invalid('Não foi possível ler o arquivo ZIP da campanha.');
        }

        try {
            $entries = $this->inspect($archive);
            $checksums = $this->decode($this->entryBytes($archive, $entries['checksums.json']));
            unset($entries['checksums.json']);
            if (count($checksums) !== count($entries)) {
                $this->invalid('As somas de verificação não correspondem ao conteúdo do pacote.');
            }

            $manifest = $this->decode($this->verifiedBytes($archive, 'manifest.json', $entries, $checksums));
            if (($manifest['format'] ?? null) !== self::FORMAT || ($manifest['version'] ?? null) !== self::VERSION) {
                $this->invalid('O formato ou a versão do pacote de campanha não é compatível.');
            }
            if (($manifest['compatible_freecast'] ?? null) !== self::COMPATIBLE_FREECAST
                || ! $this->isExportDate($manifest['exported_at'] ?? null)) {
                $this->invalid('O manifesto contém informações de exportação inválidas.');
            }
            $campaign = $this->decode($this->verifiedBytes($archive, 'campaign.json', $entries, $checksums));
            unset($entries['manifest.json'], $entries['campaign.json']);

            $assets = [];
            foreach (array_keys($entries) as $name) {
                $assets[$name] = $this->verifiedBytes($archive, $name, $entries, $checksums);
            }

            return ['campaign' => $campaign, 'assets' => $assets];
        } finally {
            $archive->close();
        }
    }

    /** @return array<string, array{index: int, size: int}> */
    private function inspect(ZipArchive $archive): array
    {
        $controls = count(self::CONTROL_LIMITS);
        if ($archive->numFiles < $controls || $archive->numFiles > self::MAX_ASSETS + $controls) {
            $this->invalid('O número de entradas do pacote é inválido.');
        }

        $entries = [];
        $total = 0;
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $entry = $archive->statIndex($index, ZipArchive::FL_ENC_RAW);
            if ($entry === false) {
                $this->invalid('Não foi possível inspecionar uma entrada do pacote.');
            }

            $name = $entry['name'];
            if ((! isset(self::CONTROL_LIMITS[$name]) && ! $this->isAssetName($name)) || isset($entries[$name])) {
                $this->invalid('O pacote contém um nome de entrada inválido ou duplicado.');
            }

            if (! in_array($entry['comp_method'], [ZipArchive::CM_STORE, ZipArchive::CM_DEFLATE], true)
                || $entry['encryption_method'] !== ZipArchive::EM_NONE
                || ! $this->isRegularFile($archive, $index)) {
                $this->invalid('O pacote contém um tipo de entrada ZIP não permitido.');
            }

            $this->checkSize($name, $entry['size'], $total);
            $total += $entry['size'];
            $entries[$name] = ['index' => $index, 'size' => $entry['size']];
        }

        if (array_diff_key(self::CONTROL_LIMITS, $entries) !== []) {
            $this->invalid('O pacote de campanha está incompleto.');
        }

        return $entries;
    }

    private function isRegularFile(ZipArchive $archive, int $index): bool
    {
        if (! $archive->getExternalAttributesIndex($index, $platform, $attributes)) {
            return false;
        }

        $unixType = ($attributes >> 16) & 0170000;
        // Atributos DOS de volume, diretório ou ponto de nova análise.
        $dosSpecialAttributes = 0x418;

        return in_array($unixType, [0, 0100000], true) && ($attributes & $dosSpecialAttributes) === 0;
    }

    private function isAssetName(string $name): bool
    {
        return preg_match('~\Aassets/[1-9][0-9]{0,18}\z~', $name) === 1;
    }

    private function isExportDate(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z\z/', $value) !== 1) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat(self::DATE_FORMAT, $value, new DateTimeZone('UTC'));

        return $date !== false && $date->format(self::DATE_FORMAT) === $value;
    }

    private function checkSize(string $name, int $size, int $total): void
    {
        $limit = self::CONTROL_LIMITS[$name] ?? self::MAX_ASSET_BYTES;
        if ($size <= 0 || $size > $limit || $size > self::MAX_TOTAL_BYTES - $total) {
            $this->invalid('O conteúdo do pacote excede os limites de tamanho ou contém uma entrada vazia.');
        }
    }

    private function verifiedBytes(ZipArchive $archive, string $name, array $entries, array $checksums): string
    {
        $checksum = $checksums[$name] ?? null;
        if (! is_string($checksum) || preg_match('/\A[0-9a-f]{64}\z/', $checksum) !== 1) {
            $this->invalid('Falta uma soma de verificação válida no pacote.');
        }

        $bytes = $this->entryBytes($archive, $entries[$name]);
        if (! hash_equals($checksum, hash('sha256', $bytes))) {
            $this->invalid('O conteúdo do pacote não corresponde à soma de verificação.');
        }

        return $bytes;
    }

    /** @param array{index: int, size: int} $entry */
    private function entryBytes(ZipArchive $archive, array $entry): string
    {
        $stream = @$archive->getStreamIndex($entry['index']);
        if ($stream === false) {
            $this->invalid('Não foi possível abrir uma entrada do pacote.');
        }

        try {
            $bytes = @stream_get_contents($stream, $entry['size'] + 1);
            if ($bytes === false || strlen($bytes) !== $entry['size'] || ! feof($stream)) {
                $this->invalid('O tamanho descompactado de uma entrada não confere com o ZIP.');
            }

            return $bytes;
        } finally {
            fclose($stream);
        }
    }

    private function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES, self::JSON_DEPTH);
    }

    private function decode(string $bytes): array
    {
        try {
            $value = json_decode($bytes, true, self::JSON_DEPTH, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->invalid('O pacote contém JSON inválido.');
        }

        if (! is_array($value)) {
            $this->invalid('O pacote contém JSON com uma estrutura inválida.');
        }

        return $value;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['archive' => $message]);
    }
}
