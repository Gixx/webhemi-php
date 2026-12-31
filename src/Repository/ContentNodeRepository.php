<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ContentNode;
use App\Entity\ContentNodeKind;
use App\Entity\ContentTree;
use App\Entity\Site;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<ContentNode>
 */
class ContentNodeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContentNode::class);
    }

    public function findLiveSiblingSlug(
        Site $site,
        ContentTree $tree,
        ?ContentNode $parent,
        string $slug,
        ?int $excludeId = null,
    ): ?ContentNode {
        $qb = $this->createQueryBuilder('n')
            ->andWhere('n.site = :site')
            ->andWhere('n.tree = :tree')
            ->andWhere('n.slug = :slug')
            ->andWhere('n.deletedAt IS NULL')
            ->setParameter('site', $site)
            ->setParameter('tree', $tree)
            ->setParameter('slug', $slug);

        if ($parent instanceof ContentNode) {
            $qb->andWhere('n.parent = :parent')->setParameter('parent', $parent);
        } else {
            $qb->andWhere('n.parent IS NULL');
        }

        if (null !== $excludeId) {
            $qb->andWhere('n.id != :excludeId')->setParameter('excludeId', $excludeId);
        }

        return $qb->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }

    /**
     * @return list<ContentNode>
     */
    public function findLiveChildren(Site $site, ContentTree $tree, ?ContentNode $parent): array
    {
        $qb = $this->createQueryBuilder('n')
            ->andWhere('n.site = :site')
            ->andWhere('n.tree = :tree')
            ->andWhere('n.deletedAt IS NULL')
            ->setParameter('site', $site)
            ->setParameter('tree', $tree)
            ->orderBy('n.sortOrder', SortDirection::Ascending)
            ->addOrderBy('n.title', SortDirection::Ascending);

        if ($parent instanceof ContentNode) {
            $qb->andWhere('n.parent = :parent')->setParameter('parent', $parent);
        } else {
            $qb->andWhere('n.parent IS NULL');
        }

        /** @var list<ContentNode> */
        return $qb->getQuery()->getResult();
    }

    /**
     * All live nodes in one tree (for explorer forest assembly).
     *
     * @return list<ContentNode>
     */
    public function findLiveByTree(Site $site, ContentTree $tree): array
    {
        /** @var list<ContentNode> */
        return $this->createQueryBuilder('n')
            ->andWhere('n.site = :site')
            ->andWhere('n.tree = :tree')
            ->andWhere('n.deletedAt IS NULL')
            ->setParameter('site', $site)
            ->setParameter('tree', $tree)
            ->orderBy('n.sortOrder', SortDirection::Ascending)
            ->addOrderBy('n.title', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<ContentNode>
     */
    public function findTrash(Site $site): array
    {
        /** @var list<ContentNode> */
        return $this->createQueryBuilder('n')
            ->andWhere('n.site = :site')
            ->andWhere('n.deletedAt IS NOT NULL')
            ->setParameter('site', $site)
            ->orderBy('n.deletedAt', SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<ContentNode>
     */
    public function findLiveDescendantsInclusive(ContentNode $root): array
    {
        $site = $root->getSite();
        if (!$site instanceof Site) {
            return [];
        }

        /** @var list<ContentNode> $all */
        $all = $this->createQueryBuilder('n')
            ->andWhere('n.site = :site')
            ->andWhere('n.tree = :tree')
            ->andWhere('n.deletedAt IS NULL')
            ->setParameter('site', $site)
            ->setParameter('tree', $root->getTree())
            ->getQuery()
            ->getResult();

        $byParent = [];
        foreach ($all as $node) {
            $pid = $node->getParent()?->getId() ?? 0;
            $byParent[$pid][] = $node;
        }

        $out = [];
        $stack = [$root];
        while ($stack !== []) {
            $current = array_pop($stack);
            $out[] = $current;
            $cid = (int) $current->getId();
            foreach ($byParent[$cid] ?? [] as $child) {
                $stack[] = $child;
            }
        }

        return $out;
    }

    public function countLiveMediaRefs(int $mediaAssetId): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->andWhere('IDENTITY(n.mediaAsset) = :mid')
            ->andWhere('n.deletedAt IS NULL')
            ->setParameter('mid', $mediaAssetId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<ContentNode>
     */
    public function findLiveMediaRefs(int $mediaAssetId): array
    {
        /** @var list<ContentNode> */
        return $this->createQueryBuilder('n')
            ->andWhere('IDENTITY(n.mediaAsset) = :mid')
            ->andWhere('n.kind = :kind')
            ->andWhere('n.deletedAt IS NULL')
            ->setParameter('mid', $mediaAssetId)
            ->setParameter('kind', ContentNodeKind::MediaRef)
            ->orderBy('n.title', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Live documents that may contain Lexical embeds (non-empty body).
     *
     * @return list<ContentNode>
     */
    public function findLiveDocumentsWithBody(Site $site): array
    {
        /** @var list<ContentNode> */
        return $this->createQueryBuilder('n')
            ->andWhere('n.site = :site')
            ->andWhere('n.kind = :kind')
            ->andWhere('n.deletedAt IS NULL')
            ->andWhere('n.body IS NOT NULL')
            ->andWhere('n.body != :empty')
            ->setParameter('site', $site)
            ->setParameter('kind', ContentNodeKind::Document)
            ->setParameter('empty', '')
            ->orderBy('n.title', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }
}
