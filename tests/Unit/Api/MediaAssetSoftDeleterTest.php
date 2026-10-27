<?php

declare(strict_types=1);

namespace App\Tests\Unit\Api;

use App\Api\MediaAssetSoftDeleter;
use App\Entity\ContentNode;
use App\Entity\ContentNodeKind;
use App\Entity\ContentTree;
use App\Entity\MediaAsset;
use App\Entity\Site;
use App\Repository\ContentNodeRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class MediaAssetSoftDeleterTest extends TestCase
{
    public function testCascadesSoftDeleteToLiveMediaRefs(): void
    {
        $site = (new Site())->setSlug('main')->setName('Main');
        $asset = (new MediaAsset())
            ->setSite($site)
            ->setContentHash('abc')
            ->setStorageKey('ab/abc')
            ->setMimeType('image/png')
            ->setByteSize(12)
            ->setOriginalFilename('a.png');
        $this->setEntityId($asset, 5);

        $ref = (new ContentNode())
            ->setSite($site)
            ->setTree(ContentTree::Site)
            ->setKind(ContentNodeKind::MediaRef)
            ->setSlug('hero')
            ->setTitle('Hero')
            ->setMediaAsset($asset);
        $this->setEntityId($ref, 11);

        $nodes = $this->createMock(ContentNodeRepository::class);
        $nodes->expects(self::once())->method('findLiveMediaRefs')->with(5)->willReturn([$ref]);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('flush');

        $cascaded = (new MediaAssetSoftDeleter($nodes, $em))->softDelete($asset, null);

        self::assertSame([11], $cascaded);
        self::assertTrue($asset->isDeleted());
        self::assertTrue($ref->isDeleted());
    }

    public function testIdempotentWhenAlreadyDeleted(): void
    {
        $site = (new Site())->setSlug('main')->setName('Main');
        $asset = (new MediaAsset())
            ->setSite($site)
            ->setContentHash('abc')
            ->setStorageKey('ab/abc')
            ->setMimeType('image/png')
            ->setByteSize(12)
            ->setOriginalFilename('a.png')
            ->setDeletedAt(new \DateTimeImmutable());

        $nodes = $this->createMock(ContentNodeRepository::class);
        $nodes->expects(self::never())->method('findLiveMediaRefs');
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('flush');

        self::assertSame([], (new MediaAssetSoftDeleter($nodes, $em))->softDelete($asset, null));
    }

    private function setEntityId(object $entity, int $id): void
    {
        $ref = new \ReflectionProperty($entity, 'id');
        $ref->setValue($entity, $id);
    }
}
