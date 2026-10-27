<?php

declare(strict_types=1);

namespace App\Tests\Unit\Api;

use App\Api\LexicalMediaEmbedScanner;
use PHPUnit\Framework\TestCase;

final class LexicalMediaEmbedScannerTest extends TestCase
{
    public function testEmptyBodyIsNotAReference(): void
    {
        $scanner = new LexicalMediaEmbedScanner();

        self::assertFalse($scanner->bodyReferencesMediaAsset(null, 1));
        self::assertFalse($scanner->bodyReferencesMediaAsset('', 1));
        self::assertFalse($scanner->bodyReferencesMediaAsset('not-json', 1));
    }

    public function testFindsNestedMediaAssetId(): void
    {
        $scanner = new LexicalMediaEmbedScanner();
        $body = json_encode([
            'root' => [
                'children' => [
                    ['type' => 'paragraph', 'children' => []],
                    [
                        'type' => 'media-embed',
                        'mediaAssetId' => 42,
                    ],
                ],
            ],
        ], \JSON_THROW_ON_ERROR);

        self::assertTrue($scanner->bodyReferencesMediaAsset($body, 42));
        self::assertFalse($scanner->bodyReferencesMediaAsset($body, 7));
    }

    public function testIgnoresUnrelatedPayload(): void
    {
        $scanner = new LexicalMediaEmbedScanner();
        $body = '{"root":{"children":[{"type":"accordion","items":[]}]}}';

        self::assertFalse($scanner->bodyReferencesMediaAsset($body, 1));
    }
}
