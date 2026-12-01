<?php

namespace App\Controller;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\HttpFoundation\Request;

trait PaginationTrait
{
    /**
     * @return array{items: Paginator, page: int, pages: int, total: int}
     */
    private function paginate(QueryBuilder $queryBuilder, Request $request, int $perPage = 10): array
    {
        $page = max(1, $request->query->getInt('page', 1));

        $paginator = new Paginator($queryBuilder, false);
        $total = count($paginator);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $paginator = new Paginator(
            $queryBuilder
                ->setFirstResult(($page - 1) * $perPage)
                ->setMaxResults($perPage),
            false,
        );

        return [
            'items' => $paginator,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }
}
