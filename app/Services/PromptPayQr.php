<?php

namespace App\Services;

use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use InvalidArgumentException;

/**
 * Builds PromptPay QR codes using the EMVCo merchant-presented format.
 */
class PromptPayQr
{
    /**
     * @return string an SVG data URI for use as an image source
     */
    public function dataUri(string $promptPayId, float $amount): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
        ])))->render($this->payload($promptPayId, $amount));
    }

    public function payload(string $promptPayId, float $amount): string
    {
        $id = preg_replace('/\D/', '', $promptPayId);

        [$type, $target] = match (strlen($id)) {
            10 => ['01', '0066'.substr($id, 1)],
            13 => ['02', $id],
            15 => ['03', $id],
            default => throw new InvalidArgumentException('The PromptPay ID must have 10, 13 or 15 digits.'),
        };

        $payload = $this->field('00', '01')
            .$this->field('01', '12')
            .$this->field('29', $this->field('00', 'A000000677010111').$this->field($type, $target))
            .$this->field('58', 'TH')
            .$this->field('53', '764')
            .$this->field('54', number_format($amount, 2, '.', ''))
            .'6304';

        return $payload.$this->checksum($payload);
    }

    private function field(string $id, string $value): string
    {
        return $id.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    /**
     * CRC-16/CCITT-FALSE, as the format requires.
     */
    private function checksum(string $data): string
    {
        $crc = 0xFFFF;

        foreach (str_split($data) as $character) {
            $crc ^= ord($character) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000 ? ($crc << 1) ^ 0x1021 : $crc << 1) & 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
