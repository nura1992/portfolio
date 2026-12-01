<?php
/**
 * Declarative CRUD module used by the content managers.
 *
 * A module declares its table, field map and list columns; the base class
 * handles listing, search, create, edit, delete, publish toggles, validation,
 * activity logging and revision snapshots. Modules can override any method.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

use Throwable;

abstract class AdminModule extends AdminController
{
    /** Database table (no prefix). */
    protected string $table = '';

    /** Human label, singular, e.g. "experience". */
    protected string $singular = 'record';

    /** Plural label used in UI copy. */
    protected string $plural = 'records';

    /** Sidebar key, also used for URLs: /admin/{key}. */
    protected string $key = '';

    /** Ordering clause. */
    protected string $order = 'sort_order ASC, id DESC';

    /** Optional custom FROM/JOIN clause, e.g. 'experiences e LEFT JOIN …'. */
    protected string $listFrom = '';

    /** Optional custom select list (defaults to *). */
    protected string $listSelect = '';

    /** Searchable columns for the list filter. */
    protected array $searchable = ['title'];

    /** Permission prefix, e.g. "projects" => projects.view / projects.manage / projects.delete. */
    protected string $permissionPrefix = '';

    /** Columns whose value is toggled with a button: column => [onLabel, offLabel]. */
    protected array $toggles = [];

    /**
     * Field definitions. Keys: type, label, rules, hint, options, default,
     * full, rows, min, max, step, nullable, placeholder, col (db column name).
     */
    protected array $fields = [];

    /** Columns shown in the index table: key => [label, type]. */
    protected array $listColumns = [];

    public function __construct()
    {
        if ($this->key === '') {
            $this->key = $this->screen;
        }
        if ($this->permissionPrefix === '') {
            $this->permissionPrefix = $this->key;
        }
    }

    /* ================================================================== */
    /* List                                                               */
    /* ================================================================== */

    public function index(): string
    {
        $db = app()->db();
        $search = trim((string) ($this->queryParam('q') ?? ''));
        $filters = [];

        $from = $this->listFrom !== '' ? $this->listFrom : $this->table;
        $select = $this->listSelect !== '' ? $this->listSelect : '*';
        $sql = 'SELECT ' . $select . ' FROM ' . $from . ' WHERE 1=1';
        $params = [];
        if ($search !== '' && $this->searchable !== []) {
            $clauses = [];
            foreach ($this->searchable as $column) {
                $clauses[] = $column . ' LIKE ?';
                $params[] = '%' . $search . '%';
            }
            $sql .= ' AND (' . implode(' OR ', $clauses) . ')';
        }
        foreach ($this->extraFilters() as $column => $value) {
            if ($value === '' || $value === null) {
                continue;
            }
            $sql .= ' AND ' . $column . ' = ?';
            $params[] = $value;
            $filters[$column] = $value;
        }
        $sql .= ' ORDER BY ' . $this->order;

        $result = $this->paginateQuery($select, $from, $sql, $params, $this->currentPage(), 20);

        return $this->page($this->view('index'), $this->extraIndexData() + [
            'rows' => $result['rows'],
            'pagination' => $result,
            'search' => $search,
            'filters' => $filters,
            'columns' => $this->listColumns,
            'fields' => $this->fields,
            'moduleKey' => $this->key,
        ], [
            'title' => ucfirst($this->plural),
            'subtitle' => $this->description(),
            'actions' => array_values(array_filter([
                $this->canCreate() ? ['label' => 'New ' . $this->singular, 'url' => url('admin/' . $this->key . '/create'), 'icon' => 'plus'] : null,
                ...$this->extraActions(),
            ])),
        ], [['label' => ucfirst($this->plural)]]);
    }

    /* ================================================================== */
    /* Create / update                                                    */
    /* ================================================================== */

    public function create(): string
    {
        if (!$this->canCreate()) {
            throw new HttpException(403, 'You cannot create ' . $this->plural . '.');
        }
        $db = app()->db();

        if ($this->isPost()) {
            $this->guardMutation($this->permissionPrefix . '.manage');
            $data = $this->validateFields(null);

            foreach ($this->beforeSave as $callback) {
                $data = $callback($data, null);
            }

            $data = $this->prepareForSave($data, null);
            $id = $db->insert($this->table, $data);
            $this->afterSave($id, $data, null);
            $this->audit($this->key . '.create', $this->singular, $id, ['title' => $data['title'] ?? $data['name'] ?? null]);
            app()->flushCache();

            $this->respond(true, ucfirst($this->singular) . ' created.', ['id' => $id], $this->afterSaveRedirect($id));
        }

        $defaults = [];
        foreach ($this->fields as $name => $field) {
            $defaults[$name] = $field['default'] ?? '';
        }

        $state = $this->formState();

        return $this->page($this->view('form'), [
            'record' => null,
            'values' => array_merge($defaults, $state['old']),
            'errors' => $state['errors'],
            'fields' => $this->fields,
            'moduleKey' => $this->key,
            'singular' => $this->singular,
        ] + $this->extraFormData(null), [
            'title' => 'New ' . $this->singular,
            'actions' => [['label' => 'Back to ' . $this->plural, 'url' => url('admin/' . $this->key), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => ucfirst($this->plural), 'url' => 'admin/' . $this->key], ['label' => 'New ' . $this->singular]]);
    }

    public function edit(?string $id = null): string
    {
        $record = $this->findRecord((int) $id);
        $db = app()->db();

        if ($this->isPost()) {
            $this->guardMutation($this->permissionPrefix . '.manage');
            $data = $this->validateFields($record);
            foreach ($this->beforeSave as $callback) {
                $data = $callback($data, $record);
            }
            $this->snapshot($this->singular, (int) $record['id'], 'Before edit');
            $data = $this->prepareForSave($data, $record);
            $db->update($this->table, $data, 'id = ?', [(int) $record['id']]);
            $this->afterSave((int) $record['id'], $data, $record);
            $this->audit($this->key . '.update', $this->singular, (int) $record['id']);
            app()->flushCache();

            $this->respond(true, ucfirst($this->singular) . ' saved.', [], $this->afterSaveRedirect((int) $record['id']));
        }

        $state = $this->formState($record);
        $values = $state['old'];

        return $this->page($this->view('form'), [
            'record' => $record,
            'values' => $values,
            'errors' => $state['errors'],
            'fields' => $this->fields,
            'moduleKey' => $this->key,
            'singular' => $this->singular,
        ] + $this->extraFormData($record), [
            'title' => 'Edit ' . $this->singular,
            'subtitle' => (string) ($record['title'] ?? $record['name'] ?? ''),
            'actions' => array_values(array_filter([
                ['label' => 'Back to ' . $this->plural, 'url' => url('admin/' . $this->key), 'icon' => 'arrow-up-right', 'variant' => 'ghost'],
                $this->canDelete() ? ['label' => 'Delete', 'url' => '#', 'icon' => 'trash', 'variant' => 'danger', 'attrs' => 'onclick="if(confirm(\'Delete this ' . e($this->singular) . '?\')){document.getElementById(\'delete-form\').submit();}return false;"'] : null,
            ])),
        ], [['label' => ucfirst($this->plural), 'url' => 'admin/' . $this->key], ['label' => 'Edit ' . $this->singular]]);
    }

    public function delete(?string $id = null): string
    {
        if (!$this->canDelete()) {
            throw new HttpException(403, 'You cannot delete ' . $this->plural . '.');
        }
        $this->guardMutation($this->permissionPrefix . '.delete');
        $record = $this->findRecord((int) $id);

        if ($this->preventDelete($record)) {
            $this->respond(false, 'This record cannot be deleted.', [], url('admin/' . $this->key), 422);
        }

        $this->snapshot($this->singular, (int) $record['id'], 'Deleted');
        app()->db()->delete($this->table, 'id = ?', [(int) $record['id']]);
        $this->afterDelete($record);
        $this->audit($this->key . '.delete', $this->singular, (int) $record['id'], ['title' => $record['title'] ?? $record['name'] ?? null]);
        app()->flushCache();

        $this->respond(true, ucfirst($this->singular) . ' deleted.', [], url('admin/' . $this->key));
    }

    /** Toggle a boolean column, preserving the previous state for audit. */
    public function toggle(?string $id = null): string
    {
        $column = (string) ($this->queryParam('column') ?? $this->input('column', ''));
        if (!array_key_exists($column, $this->toggles)) {
            throw new HttpException(400, 'Invalid toggle column.');
        }
        $this->guardMutation($this->permissionPrefix . '.manage');
        $record = $this->findRecord((int) $id);
        $new = (int) $record[$column] === 1 ? 0 : 1;
        app()->db()->update($this->table, [$column => $new], 'id = ?', [(int) $record['id']]);
        $this->audit($this->key . '.toggle', $this->singular, (int) $record['id'], [$column => $new]);
        app()->flushCache();
        flash('success', ucfirst($this->singular) . ' updated.');
        back(url('admin/' . $this->key));
    }

    /** Reorder rows by POSTed id list (used by drag/drop or arrow buttons). */
    public function reorder(): string
    {
        $this->guardMutation($this->permissionPrefix . '.manage');
        $ids = array_filter(array_map('intval', explode(',', (string) $this->input('ids', ''))));
        foreach (array_values($ids) as $index => $id) {
            app()->db()->update($this->table, ['sort_order' => $index + 1], 'id = ?', [$id]);
        }
        $this->audit($this->key . '.reorder', $this->singular);
        app()->flushCache();
        $this->respond(true, 'Order saved.');
        return '';
    }

    /**
     * Paginate a query that may use a custom FROM/JOIN clause, without
     * wrapping it in a derived table (which MySQL rejects for some queries).
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    protected function paginateQuery(string $select, string $from, string $sql, array $params, int $page, int $perPage): array
    {
        $db = app()->db();
        $countSql = 'SELECT COUNT(*) AS c FROM ' . $from . ' WHERE 1=1';
        // Reuse the WHERE clause of the list query.
        $wherePos = stripos($sql, ' WHERE ');
        if ($wherePos !== false) {
            $tail = substr($sql, $wherePos);
            $orderPos = stripos($tail, ' ORDER BY ');
            if ($orderPos !== false) {
                $tail = substr($tail, 0, $orderPos);
            }
            $countSql .= substr($tail, strlen(' WHERE '));
        }
        $total = (int) ($db->first($countSql, $params)['c'] ?? 0);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $rows = $db->select($sql . ' LIMIT ' . $perPage . ' OFFSET ' . $offset, $params);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
    }

    /* ================================================================== */
    /* Hooks                                                              */
    /* ================================================================== */

    /** @var array<int, callable> */
    protected array $beforeSave = [];

    protected function description(): string
    {
        return 'Create, edit and publish ' . $this->plural . '.';
    }

    protected function view(string $name): string
    {
        return $this->key . '/' . $name;
    }

    protected function canCreate(): bool
    {
        return can($this->permissionPrefix . '.manage') || can($this->permissionPrefix . '.create');
    }

    protected function canDelete(): bool
    {
        return can($this->permissionPrefix . '.delete');
    }

    protected function extraFilters(): array
    {
        return [];
    }

    protected function extraIndexData(): array
    {
        return [];
    }

    protected function extraFormData(?array $record): array
    {
        return [];
    }

    protected function extraActions(): array
    {
        return [];
    }

    protected function preventDelete(array $record): bool
    {
        return false;
    }

    protected function afterSaveRedirect(int $id): string
    {
        return url('admin/' . $this->key . '/edit/' . $id);
    }

    protected function afterSave(int $id, array $data, ?array $previous): void
    {
    }

    protected function afterDelete(array $record): void
    {
    }

    /** Convert validated form values into a database payload. */
    protected function prepareForSave(array $data, ?array $previous): array
    {
        $payload = [];
        foreach ($this->fields as $name => $field) {
            $column = $field['col'] ?? $name;
            if (!array_key_exists($name, $data) && !array_key_exists($column, $data)) {
                continue;
            }
            $value = $data[$name] ?? $data[$column] ?? null;
            $type = $field['type'] ?? 'text';
            if ($type === 'switch' || $type === 'checkbox') {
                $value = (int) ((string) $value === '1' || $value === true || $value === 1);
            }
            if ($type === 'number') {
                $value = $value === '' || $value === null ? null : (int) $value;
            }
            if ($type === 'float') {
                $value = $value === '' || $value === null ? null : (float) $value;
            }
            if ($type === 'datetime' && $value === '') {
                $value = null;
            }
            if ($type === 'tags' && is_array($value)) {
                $value = implode(', ', array_filter(array_map('trim', $value)));
            }
            if ($type === 'json') {
                $decoded = is_string($value) ? json_decode($value, true) : $value;
                $value = json_encode($decoded ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
            $payload[$column] = $value;
        }
        if ($this->usesTimestamps()) {
            $payload['updated_at'] = date('Y-m-d H:i:s');
        }
        return $payload;
    }

    protected function usesTimestamps(): bool
    {
        static $cache = [];
        if (isset($cache[$this->table])) {
            return $cache[$this->table];
        }
        try {
            $columns = app()->db()->select('SHOW COLUMNS FROM ' . $this->table);
            $names = array_map(static fn ($c) => strtolower((string) $c['Field']), $columns);
            return $cache[$this->table] = in_array('updated_at', $names, true);
        } catch (Throwable) {
            return $cache[$this->table] = false;
        }
    }

    protected function findRecord(int $id): array
    {
        $record = app()->db()->first('SELECT * FROM ' . $this->table . ' WHERE id = ?', [$id]);
        if ($record === null) {
            throw new HttpException(404, ucfirst($this->singular) . ' not found');
        }
        return $record;
    }

    /** Validate declared fields and return clean values. */
    protected function validateFields(?array $record): array
    {
        $rules = [];
        foreach ($this->fields as $name => $field) {
            if (!empty($field['skip_validation'])) {
                continue;
            }
            $rules[$name] = $field['rules'] ?? 'nullable';
        }
        $input = app()->request()->all();
        foreach ($this->fields as $name => $field) {
            if (($field['type'] ?? '') === 'switch' || ($field['type'] ?? '') === 'checkbox') {
                $input[$name] = (string) ($input[$name] ?? '0');
            }
        }
        $validator = Validator::make($input, $rules, $this->labels());
        if ($validator->fails()) {
            if ($this->wantsJson()) {
                app()->response()->json(['ok' => false, 'message' => $validator->firstError(), 'errors' => $validator->errors()], 422);
            }
            session()->flashOldInput($input);
            session()->flashErrors($validator->errors());
            flash('error', $validator->firstError() ?? 'Please check the form.');
            $back = $record === null ? url('admin/' . $this->key . '/create') : url('admin/' . $this->key . '/edit/' . (int) $record['id']);
            back($back);
        }
        return $validator->validated();
    }

    protected function labels(): array
    {
        $labels = [];
        foreach ($this->fields as $name => $field) {
            $labels[$name] = $field['label'] ?? ucfirst(str_replace('_', ' ', $name));
        }
        return $labels;
    }
}
