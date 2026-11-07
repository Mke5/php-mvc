<?php

/**
 * Bootstrap-styled pagination links.
 *
 * Usage: $pager = new Core\Pager(limit: 10, window: 2);
 */

namespace Core;

defined('BASE_PATH') OR exit('Access Denied!');

class Pager
{
    public int $offset = 0;
    public int $page_number = 1;
    public int $start = 1;
    public int $end = 1;
    public int $limit = 10;
    public int $window = 2;

    public string $nav_class = '';
    public string $ul_class = 'pagination';
    public string $li_class = 'page-item';
    public string $a_class = 'page-link';

    public function __construct(int $limit = 10, int $window = 2)
    {
        $this->limit = max(1, $limit);
        $this->window = max(0, $window);

        $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
        $this->page_number = max(1, (int) ($page ?: 1));

        $this->start = max(1, $this->page_number - $this->window);
        $this->end = $this->page_number + $this->window;
        $this->offset = ($this->page_number - 1) * $this->limit;
    }

    /** Build the URL for a given page, keeping the current route and filters. */
    public function urlFor(int $page): string
    {
        $params = $_GET;
        unset($params['page']);

        $query = http_build_query($params + ['page' => $page]);

        return ROOT_URL . '/' . ltrim((string) ($params['url'] ?? ''), '/') . '?' . $query;
    }

    /** Render the pagination control. */
    public function display(?int $record_count = null): void
    {
        $record_count ??= $this->limit;

        $hasPrevious = $this->page_number > 1;
        $hasNext = $record_count >= $this->limit;

        if (!$hasPrevious && !$hasNext) {
            return;
        }

        $html = '<nav class="' . esc($this->nav_class) . '" aria-label="Pagination"><ul class="' . esc($this->ul_class) . '">';

        if ($hasPrevious) {
            $html .= $this->item('First', $this->urlFor(1));
            $html .= $this->item('Previous', $this->urlFor($this->page_number - 1));
        }

        for ($page = $this->start; $page <= $this->end; $page++) {
            if ($page === $this->page_number) {
                $html .= $this->item((string) $page, $this->urlFor($page), true);
            } else {
                $html .= $this->item((string) $page, $this->urlFor($page));
            }
        }

        if ($hasNext) {
            $html .= $this->item('Next', $this->urlFor($this->page_number + 1));
        }

        $html .= '</ul></nav>';

        echo $html;
    }

    private function item(string $label, string $href, bool $active = false): string
    {
        $liClass = $this->li_class . ($active ? ' active' : '');
        $aria = $active ? ' aria-current="page"' : '';

        return '<li class="' . esc($liClass) . '">'
            . '<a class="' . esc($this->a_class) . '" href="' . esc($href) . '"' . $aria . '>'
            . esc($label) . '</a></li>';
    }
}
