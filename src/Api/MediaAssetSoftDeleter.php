<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\MediaAsset;
use App\Entity\User;
use App\Repository\ContentNodeRepository;
use Doctrine\ORM\EntityManagerInterface;

final class MediaAssetSoftDeleter
{
    public function __construct(
        private readonly ContentNodeRepository $nodes,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Soft-deletes the library asset and cascades soft-delete to live media_ref links.
     *
     * @return list<int> Cascaded soft-deleted media_ref node ids (for undo)
     */
    public function softDelete(MediaAsset $asset, ?User $actor): array
    {
        if ($asset->isDeleted()) {
            return [];
        }

        $now = new \DateTimeImmutable();
        $cascadedIds = [];
        foreach ($this->nodes->findLiveMediaRefs((int) $asset->getId()) as $ref) {
            if ($ref->isDeleted()) {
                continue;
            }
            $ref
                ->setOriginalParent($ref->getParent())
                ->setDeletedAt($now)
                ->setDeletedBy($actor)
                ->touch();
            $cascadedIds[] = (int) $ref->getId();
        }

        $asset
            ->setDeletedAt($now)
            ->setDeletedBy($actor)
            ->touch();
        $this->em->flush();

        return $cascadedIds;
    }
}
