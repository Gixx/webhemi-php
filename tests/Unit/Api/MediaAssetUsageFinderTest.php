<?php

declare(strict_types=1);

namespace App\Tests\Unit\Api;

use App\Api\LexicalMediaEmbedScanner;
use App\Api\MediaAssetUsageFinder;
use App\Entity\ContentNode;
use App\Entity\ContentNodeKind;
use App\Entity\ContentTree;
use App\Entity\MediaAsset;
use App\Entity\Site;
use App\Repository\ContentNodeRepository;
use PHPUnit\Framework\TestCase;

final class MediaAssetUsageFinderTest extends TestCase
{
    public function testReportsMediaRefsAndEmbeds(): void
    {
        $site = (new Site())->setSlug('main')->setName('Main');
        $asset = (new MediaAsset())
            ->setSite($site)
            ->setContentHash('abc')
            ->setStorageKey('ab/abc')
            ->setMimeType('image/png')
            ->setByteSize(12)
            ->setOriginalFilename('a.png');
        $this->setEntityId($asset, 9);

        $ref = (new ContentNode())
            ->setSite($site)
            ->setTree(ContentTree::Site)
            ->setKind(ContentNodeKind::MediaRef)
            ->setSlug('photo')
            ->setTitle('Photo')
            ->setMediaAsset($asset);
        $this->setEntityId($ref, 21);

        $doc = (new ContentNode())
            ->setSite($site)
            ->setTree(ContentTree::Site)
            ->setKind(ContentNodeKind::Document)
            ->setSlug('about')
            ->setTitle('About')
            ->setBody('{"root":{"children":[{"mediaAssetId":9}]}}');
        $this->setEntityId($doc, 33);

        $nodes = $this->createMock(ContentNodeRepository::class);
        $nodes->expects(self::once())->method('findLiveMediaRefs')->with(9)->willReturn([$ref]);
        $nodes->expects(self::once())->method('findLiveDocumentsWithBody')->with($site)->willReturn([$doc]);

        $usage = (new MediaAssetUsageFinder($nodes, new LexicalMediaEmbedScanner()))->find($site, $asset);

        self::assertSame([['id' => 21, 'title' => 'Photo', 'slug' => 'photo']], $usage['mediaRefs']);
        self::assertSame([['documentId' => 33, 'title' => 'About']], $usage['embeds']);
    }

    private function setEntityId(object $entity, int $id): void
    {
        $ref = new \ReflectionProperty($entity, 'id');
        $ref->setValue($entity, $id);
    }
}
