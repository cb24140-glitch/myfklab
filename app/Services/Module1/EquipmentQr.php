<?php

namespace App\Services\Module1;

use App\Models\Equipment;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use RuntimeException;

/**
 * Equipment QR references (Module 1), stored in Equipment.equipment_QrCode (unique).
 * Every physical unit has its own reference. The "EQ-" prefix is reserved for equipment;
 * booking QR codes (Module 2) and borrowing-request QR codes (Module 3) use their own prefixes,
 * so one reference can never point at two kinds of record.
 */
final class EquipmentQr
{
    public const PREFIX = 'EQ-';

    // Crockford base32 without the look-alike characters I, L, O and U, so a printed label reads unambiguously.
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const ATTEMPTS = 10;

    /** A new reference such as EQ-7KQ2-M9XD that no equipment (including deleted equipment) uses. */
    public function generate(): string
    {
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $reference = self::PREFIX.$this->block().'-'.$this->block();

            if (! Equipment::withTrashed()->where('equipment_QrCode', $reference)->exists()) {
                return $reference;
            }
        }

        throw new RuntimeException('Could not generate a unique equipment QR reference.');
    }

    /** Normalises a typed or scanned reference: trims, upper-cases and accepts a full identification URL. */
    public function normalise(string $input): string
    {
        $value = trim($input);

        if (str_contains($value, '/')) {
            $value = basename(parse_url($value, PHP_URL_PATH) ?: $value);
        }

        return strtoupper(rawurldecode($value));
    }

    public function find(string $input, bool $withTrashed = false): ?Equipment
    {
        $reference = $this->normalise($input);

        if ($reference === '' || ! str_starts_with($reference, self::PREFIX)) {
            return null;
        }

        return Equipment::query()
            ->when($withTrashed, fn ($query) => $query->withTrashed())
            ->where('equipment_QrCode', $reference)
            ->first();
    }

    /**
     * The URL a QR label encodes; scanning it opens the identification page. It is built on the
     * configured application URL (APP_URL), never on the address of the request that printed it,
     * so a label printed from a laptop at http://127.0.0.1 still points at the deployed site.
     */
    public function url(Equipment $equipment): string
    {
        $path = route('m1.equipment.identify', ['reference' => $equipment->equipment_QrCode], absolute: false);

        // A relative route keeps the current root's subfolder (for example /myfklab); APP_URL already has it.
        $base = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        if ($base !== '' && str_starts_with($path, $base.'/')) {
            $path = substr($path, strlen($base));
        }

        return rtrim((string) config('app.url'), '/').$path;
    }

    /**
     * Why labels printed now would not open MyFKLab on a phone, or null when the configured
     * application URL is a usable public address.
     */
    public function deploymentUrlProblem(): ?string
    {
        $url = (string) config('app.url');
        $host = rtrim(strtolower(trim((string) parse_url($url, PHP_URL_HOST), '[]')), '.');
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        // Addresses a phone cannot reach: loopback, "any address", and names that only resolve locally.
        $local = in_array($host, ['localhost', '0.0.0.0', '::', '::1'], true)
            || str_starts_with($host, '127.')
            || (bool) preg_match('/\.(localhost|test|local|internal|invalid)$/', $host);

        return match (true) {
            $host === '' || ! in_array($scheme, ['http', 'https'], true) => 'The application URL (APP_URL) is not set to a valid web address.',
            $local => "The application URL (APP_URL) is {$url}, which only works on this computer or network. Set it to MyFKLab's deployed address before printing labels.",
            default => null,
        };
    }

    /**
     * The label's QR code as inline SVG (no image extension needed): error correction level M and
     * the four-module quiet zone the QR standard requires, so ordinary phone cameras read it.
     */
    public function svg(Equipment $equipment, int $size = 240): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 4), new SvgImageBackEnd));
        $svg = $writer->writeString($this->url($equipment), 'UTF-8', ErrorCorrectionLevel::M());

        // Drop the XML declaration so the SVG can sit inside HTML; the library writes only shapes.
        return trim(preg_replace('/^<\?xml[^>]*\?>/', '', $svg));
    }

    private function block(): string
    {
        $block = '';

        for ($i = 0; $i < 4; $i++) {
            $block .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $block;
    }
}
