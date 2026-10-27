<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\MediaAsset;
use App\Entity\Site;
use App\Repository\ContentNodeRepository;

final class MediaAssetUsageFinder
{
    public function __construct(
        private readonly ContentNodeRepository $nodes,
        private readonly LexicalMediaEmbedScanner $scanner,
    ) {
    }

    /**
     * @return array{
     *     mediaRefs: list<array{id: int, title: string, slug: string}>,
     *     embeds: list<array{documentId: int, title: string}>
     * }
     */
    public function find(Site $site, MediaAsset $asset): array
    {
        $mediaAssetId = (int) $asset->getId();
        $mediaRefs = [];
        foreach ($this->nodes->findLiveMediaRefs($mediaAssetId) as $node) {
            $mediaRefs[] = [
                'id' => (int) $node->getId(),
                'title' => $node->getTitle(),
                'slug' => $node->getSlug(),
            ];
        }

        $embeds = [];
        foreach ($this->nodes->findLiveDocumentsWithBody($site) as $document) {
            if ($this->scanner->bodyReferencesMediaAsset($document->getBody(), $mediaAssetId)) {
                $embeds[] = [
                    'documentId' => (int) $document->getId(),
                    'title' => $document->getTitle(),
                ];
            }
        }

        return [
            'mediaRefs' => $mediaRefs,
            'embeds' => $embeds,
        ];
    }

    public function hasLiveEmbeds(Site $site, MediaAsset $asset): bool
    {
        $mediaAssetId = (int) $asset->getId();
        foreach ($this->nodes->findLiveDocumentsWithBody($site) as $document) {
            if ($this->scanner->bodyReferencesMediaAsset($document->getBody(), $mediaAssetId)) {
                return true;
            }
        }

        return false;
    }
}
