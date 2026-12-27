<?php

namespace App\Libraries;

/**
 * Filters, column sorting, pagination and CSV download for the admin list screens.
 * Everything lives in the query string, so a filtered and sorted page can be bookmarked.
 */
class ListTable
{
    public const PER_PAGE = 20;

    public array $f = [];
    public string $sort = '';
    public string $dir = 'asc';
    public int $total = 0;
    public int $page = 1;
    public int $pages = 1;

    /**
     * @param string $path    route of the list, e.g. admin/doctors
     * @param array  $filters query-string names of the filters
     * @param array  $sorts   sort key in the URL => column or SQL expression
     * @param array  $newest  sort keys (dates, amounts) whose first click shows the biggest first
     */
    public function __construct(private string $path, array $filters, private array $sorts = [], private array $newest = ['created'])
    {
        foreach ($filters as $k) {
            $this->f[$k] = $this->get($k);
            // A hand-typed bad date would make MySQL throw, so it is ignored.
            if (($k === 'from' || $k === 'to') && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->f[$k])) {
                $this->f[$k] = '';
            }
        }
        if (isset($sorts[$this->get('sort')])) {
            $this->sort = $this->get('sort');
            $this->dir  = $this->get('dir') === 'desc' ? 'desc' : 'asc';
        }
    }

    private function get(string $k): string
    {
        $v = service('request')->getGet($k);

        return is_string($v) ? trim($v) : '';
    }

    /** True when any filter is in use. */
    public function filtered(): bool
    {
        return $this->active() !== [];
    }

    private function active(): array
    {
        return array_filter($this->f, static fn ($v) => $v !== '');
    }

    private function sorting(): array
    {
        return $this->sort === '' ? [] : ['sort' => $this->sort, 'dir' => $this->dir];
    }

    private function url(array $query): string
    {
        return site_url($this->path) . ($query === [] ? '' : '?' . http_build_query($query));
    }

    /** Applies the chosen column, or $default when none is chosen. $tie keeps the page order stable. */
    private function order($q, callable $default, string $tie): void
    {
        if ($this->sort === '') {
            $default($q);
            $q->orderBy($tie, 'DESC');

            return;
        }
        $q->orderBy($this->sorts[$this->sort], $this->dir, false)->orderBy($tie, $this->dir);
    }

    /** The rows of the current page. */
    public function rows($q, callable $default, string $tie): array
    {
        $this->total = $q->countAllResults(false);
        $this->pages = max(1, (int) ceil($this->total / self::PER_PAGE));
        $this->page  = min($this->pages, max(1, (int) $this->get('page')));
        $this->order($q, $default, $tie);

        return $q->get(self::PER_PAGE, ($this->page - 1) * self::PER_PAGE)->getResultArray();
    }

    public function wantsCsv(): bool
    {
        return $this->get('export') === 'csv';
    }

    /** Every row that matches the filters (not only the current page), in the chosen order. */
    public function all($q, callable $default, string $tie): array
    {
        $this->order($q, $default, $tie);

        return $q->get()->getResultArray();
    }

    public function csv(string $name, array $header, array $rows)
    {
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF"); // lets Excel read UTF-8
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map([self::class, 'cell'], $row), ',', '"', '');
        }
        rewind($out);
        $data = stream_get_contents($out);
        fclose($out);

        return service('response')->download($name . '-' . date('Y-m-d') . '.csv', $data);
    }

    /** Keeps the leading zero of phone numbers in Excel, and stops typed text running as a formula. */
    private static function cell($v): string
    {
        $v = (string) $v;
        if (preg_match('/^(0\d{6,}|\+[\d ()-]{6,})$/', $v)) {
            return "\t" . $v;
        }
        if ($v !== '' && ! is_numeric($v) && str_contains("=+-@\t\r", $v[0])) {
            return "'" . $v;
        }

        return $v;
    }

    /** Column heading that sorts by it; a second click reverses. Sorting returns to page 1. */
    public function th(string $key, string $label): string
    {
        $on   = $this->sort === $key;
        $next = $on ? ($this->dir === 'asc' ? 'desc' : 'asc') : (in_array($key, $this->newest, true) ? 'desc' : 'asc');
        $url  = $this->url($this->active() + ['sort' => $key, 'dir' => $next]);

        return '<th' . ($on ? ' aria-sort="' . ($this->dir === 'asc' ? 'ascending' : 'descending') . '"' : '') . '><a class="hb-sort' . ($on ? ' on' : '') . '" href="' . esc($url, 'attr') . '">'
            . esc($label) . ' <span aria-hidden="true">' . ($on ? ($this->dir === 'asc' ? '▲' : '▼') : '↕') . '</span></a></th>';
    }

    /** Keeps the chosen sort when the filter form is submitted. */
    public function hidden(): string
    {
        $html = '';
        foreach ($this->sorting() as $k => $v) {
            $html .= '<input type="hidden" name="' . $k . '" value="' . esc($v, 'attr') . '">';
        }

        return $html;
    }

    public function search(string $placeholder): string
    {
        return '<div class="hb-field"><input class="hb-input" type="search" name="q" aria-label="Search" placeholder="' . esc($placeholder, 'attr')
            . '" value="' . esc($this->f['q'], 'attr') . '" style="min-width:240px"></div>';
    }

    /** Filter dropdown that applies as soon as a value is picked. */
    public function select(string $name, string $all, array $options): string
    {
        $html = '<div class="hb-field"><select class="hb-select" name="' . $name . '" aria-label="' . esc($all, 'attr') . '" onchange="this.form.submit()"><option value="">' . esc($all) . '</option>';
        foreach ($options as $value => $label) {
            $html .= '<option value="' . esc((string) $value, 'attr') . '"' . ($this->f[$name] === (string) $value ? ' selected' : '') . '>' . esc($label) . '</option>';
        }

        return $html . '</select></div>';
    }

    public function date(string $name, string $label): string
    {
        return '<div class="hb-field"><label>' . esc($label) . '</label><input class="hb-input" type="date" name="' . $name . '" value="' . esc($this->f[$name], 'attr') . '"></div>';
    }

    /** Filter, Clear and Download CSV. */
    public function buttons(): string
    {
        $csv = $this->url($this->active() + $this->sorting() + ['export' => 'csv']);

        return '<button class="hb-btn hb-btn-outline">Filter</button>'
            . ($this->filtered() || $this->sort !== '' ? '<a class="hb-btn hb-btn-outline" href="' . site_url($this->path) . '">Clear</a>' : '')
            . '<a class="hb-btn hb-btn-outline" href="' . esc($csv, 'attr') . '" download><i data-lucide="download" class="h-4 w-4"></i> Download CSV</a>';
    }

    public function pager(): string
    {
        return view('admin/partials/pager', [
            'base'  => site_url($this->path), 'query' => $this->active() + $this->sorting(),
            'page'  => $this->page, 'pages' => $this->pages, 'total' => $this->total, 'perPage' => self::PER_PAGE,
        ]);
    }
}
