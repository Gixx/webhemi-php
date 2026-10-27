<?php

declare(strict_types=1);

namespace App\Api;

/**
 * Walks Lexical editor-state JSON for media asset references.
 * Forward-compatible: media embed blocks are not shipped yet; any node with
 * numeric {@see mediaAssetId} matching the target counts as an embed.
 */
final class LexicalMediaEmbedScanner
{
    public function bodyReferencesMediaAsset(?string $body, int $mediaAssetId): bool
    {
        if (null === $body || '' === $body) {
            return false;
        }

        try {
            $decoded = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return false;
        }

        if (!\is_array($decoded)) {
            return false;
        }

        return $this->walk($decoded, $mediaAssetId);
    }

    private function walk(mixed $node, int $mediaAssetId): bool
    {
        if (!\is_array($node)) {
            return false;
        }

        if (
            \array_key_exists('mediaAssetId', $node)
            && is_numeric($node['mediaAssetId'])
            && (int) $node['mediaAssetId'] === $mediaAssetId
        ) {
            return true;
        }

        foreach ($node as $value) {
            if (\is_array($value) && $this->walk($value, $mediaAssetId)) {
                return true;
            }
        }

        return false;
    }
}
