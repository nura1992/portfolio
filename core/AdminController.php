<?php
/**
 * Base class for every Admin Studio screen.
 *
 * Handles: JSON detection, POST guards, flash/validation helpers, the shared
 * admin layout and small render conveniences used by all modules.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

abstract class AdminController extends Controller
{
    protected string $activeKey = 'dashboard';
    protected string $screen = 'dashboard';
    protected string $action = 'index';
    protected ?string $param = null;
    protected array $query = [];

    public function boot(array $route): void
    {
        $this->route = $route;
        $this->screen = (string) ($route['screen'] ?? 'dashboard');
        $this->action = (string) ($route['action'] ?? 'index');
        $this->param = isset($route['param']) ? (string) $route['param'] : null;
        $this->query = (array) ($route['query'] ?? []);
    }

    /* ------------------------------------------------------------------ */
    /* Rendering                                                          */
    /* ------------------------------------------------------------------ */

    protected function render(string $view, array $data = [], ?string $title = null, ?string $active = null, array $breadcrumbs = []): string
    {
        $content = app()->view()->render('admin/' . $view, $data);
        return app()->view()->render('admin/layouts/app', [
            'content' => $content,
            'title' => $title ?? $data['title'] ?? 'Dashboard',
            'active' => $active ?? $this->activeKey,
            'breadcrumbs' => $breadcrumbs,
            'screen' => $this->screen,
            'action' => $this->action,
        ]);
    }

    /** Render a page shell with a page head (title + subtitle + actions). */
    protected function page(string $view, array $data = [], array $head = [], array $breadcrumbs = []): string
    {
        $title = $head['title'] ?? $data['title'] ?? 'Dashboard';
        return $this->render($view, $data + [
            'head' => $head,
            'title' => $title,
            'active' => $head['active'] ?? $this->activeKey,
        ], $title, $head['active'] ?? $this->activeKey, $breadcrumbs);
    }

    /* ------------------------------------------------------------------ */
    /* Request helpers                                                    */
    /* ------------------------------------------------------------------ */

    protected function isPost(): bool
    {
        return app()->request()->isPost();
    }

    protected function wantsJson(): bool
    {
        return app()->request()->wantsJson();
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return app()->request()->input($key, $default);
    }

    protected function queryParam(string $key, mixed $default = null): mixed
    {
        return app()->request()->query($key, $default);
    }

    protected function currentPage(): int
    {
        return max(1, (int) ($this->queryParam('page') ?? 1));
    }

    /** JSON success payload that also works for regular form posts. */
    protected function respond(bool $ok, string $message, array $extra = [], ?string $redirect = null, int $status = 200): never
    {
        if ($this->wantsJson()) {
            app()->response()->json(['ok' => $ok, 'message' => $message] + $extra, $ok ? $status : max(400, $status));
        }
        flash($ok ? 'success' : 'error', $message);
        if ($redirect !== null) {
            app()->redirect($redirect);
        }
        back(url('admin/' . $this->screen));
    }

    /** Guard a mutating endpoint: POST + CSRF. */
    protected function guardMutation(?string $permission = null): void
    {
        if (!$this->isPost()) {
            if ($this->wantsJson()) {
                app()->response()->json(['ok' => false, 'message' => 'Method not allowed.'], 405);
            }
            app()->redirect('admin/' . $this->screen);
        }
        if (!app()->security()->validateCsrf(app()->request())) {
            if ($this->wantsJson()) {
                app()->response()->json(['ok' => false, 'message' => 'Your session expired. Please refresh the page and try again.'], 419);
            }
            flash('error', 'Your session expired. Please refresh the page and try again.');
            back(url('admin/' . $this->screen));
        }
        if ($permission !== null && !can($permission)) {
            if ($this->wantsJson()) {
                app()->response()->json(['ok' => false, 'message' => 'You do not have permission for this action.'], 403);
            }
            app()->response()->html(app()->view()->render('errors/403', ['message' => 'You do not have permission for this action.']), 403);
        }
    }

    /** Validate POST input; on failure flash errors + old input and return to the form. */
    protected function validateOrReturn(array $rules, array $labels = [], ?string $backTo = null): array
    {
        $validator = Validator::make(app()->request()->all(), $rules, $labels);
        if ($validator->fails()) {
            if ($this->wantsJson()) {
                app()->response()->json([
                    'ok' => false,
                    'message' => $validator->firstError() ?? 'Please check the form.',
                    'errors' => $validator->errors(),
                ], 422);
            }
            session()->flashOldInput(app()->request()->all());
            session()->flashErrors($validator->errors());
            flash('error', $validator->firstError() ?? 'Please check the highlighted fields.');
            back($backTo ?? url('admin/' . $this->screen));
        }
        return $validator->validated();
    }

    /** Log an activity entry for the current admin action. */
    protected function audit(string $action, ?string $subjectType = null, ?int $subjectId = null, array $meta = []): void
    {
        try {
            app()->audit()->record($action, $subjectType, $subjectId, $meta);
        } catch (\Throwable $e) {
            app()->log()->warning('Audit failed: ' . $e->getMessage());
        }
    }

    /** Snapshot a record before mutating it, so it can be restored later. */
    protected function snapshot(string $type, int $id, ?string $label = null): void
    {
        try {
            app()->get('revisions')->snapshot($type, $id, $label);
        } catch (\Throwable $e) {
            app()->log()->warning('Revision snapshot failed: ' . $e->getMessage());
        }
    }

    /* ------------------------------------------------------------------ */
    /* Small view data helpers                                            */
    /* ------------------------------------------------------------------ */

    protected function statusOptions(): array
    {
        return ['draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled', 'archived' => 'Archived'];
    }

    protected function yesNo(): array
    {
        return [1 => 'Yes', 0 => 'No'];
    }

    /** Prepare old-input + validation errors for a form view. */
    protected function formState(array $defaults = []): array
    {
        $old = session()->pullOldInput();
        $errors = session()->pullErrors();
        return [
            'old' => array_merge($defaults, $old),
            'errors' => $errors,
        ];
    }
}
