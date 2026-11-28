<?php

namespace App\Http;

final readonly class Pagination
{
    public array $items;
    public int $currentPage;
    public int $totalPages;
    public int $totalItems;
    public int $perPage;
    public string $queryParameter;

    private function __construct(
        array $items,
        int $currentPage,
        int $totalPages,
        int $totalItems,
        int $perPage,
        string $queryParameter
    ) {
        $this->items = $items;
        $this->currentPage = $currentPage;
        $this->totalPages = $totalPages;
        $this->totalItems = $totalItems;
        $this->perPage = $perPage;
        $this->queryParameter = $queryParameter;
    }

    public static function fromRequest(
        array $items,
        string $queryParameter = 'page',
        int $perPage = 10
    ): self {
        if ($perPage < 1) {
            throw new \InvalidArgumentException('O tamanho da página deve ser maior que zero.');
        }

        $requestedPage = $_GET[$queryParameter] ?? $_POST[$queryParameter] ?? null;
        $page = is_string($requestedPage) || is_int($requestedPage)
            ? filter_var($requestedPage, FILTER_VALIDATE_INT)
            : false;
        $page = $page === false ? 1 : max(1, $page);
        $totalItems = count($items);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = min($page, $totalPages);

        return new self(
            array_slice($items, ($currentPage - 1) * $perPage, $perPage),
            $currentPage,
            $totalPages,
            $totalItems,
            $perPage,
            $queryParameter
        );
    }
}
