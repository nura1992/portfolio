<?php
/**
 * Admin users: create, edit, deactivate, reset passwords, assign roles.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;
use Core\Validator;

final class UsersController extends AdminController
{
    protected string $activeKey = 'users';

    public function index(): string
    {
        $db = app()->db();
        $search = trim((string) ($this->queryParam('q') ?? ''));
        $sql = 'SELECT u.*, r.name AS role_name, r.slug AS role_slug FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
            $params = ['%' . $search . '%', '%' . $search . '%'];
        }
        $sql .= ' ORDER BY u.id';
        $result = admin_paginate($sql, $params, $this->currentPage(), 20);

        return $this->page('users/index', [
            'users' => $result['rows'],
            'pagination' => $result,
            'search' => $search,
        ], [
            'title' => 'Admin users',
            'subtitle' => 'People who can sign in to this dashboard and what they may do.',
            'actions' => can('users.create') ? [['label' => 'Invite user', 'url' => url('admin/users/create'), 'icon' => 'plus']] : [],
        ], [['label' => 'Users']]);
    }

    public function create(): string
    {
        if (!can('users.create')) {
            throw new HttpException(403, 'You cannot create users.');
        }
        return $this->formPage(null);
    }

    public function edit(?string $id = null): string
    {
        return $this->formPage($this->find((int) $id));
    }

    private function formPage(?array $user): string
    {
        $db = app()->db();
        $isSelf = $user !== null && (int) $user['id'] === (int) (auth()->id() ?? 0);

        if ($this->isPost()) {
            $this->guardMutation($user === null ? 'users.create' : 'users.update');
            $input = app()->request()->all();
            $isSelfRequest = $user !== null && (int) $user['id'] === (int) (auth()->id() ?? 0);

            $rules = [
                'name' => 'required|max:120',
                'email' => 'required|email|max:190',
                'role_id' => 'required|integer',
                'job_title' => 'nullable|max:120',
                'phone' => 'nullable|max:40',
                'password' => $user === null ? 'required|min:10' : 'nullable|min:10',
                'is_active' => 'nullable|in:0,1',
            ];
            $validator = Validator::make($input, $rules);
            if ($validator->fails()) {
                session()->flashOldInput($input);
                session()->flashErrors($validator->errors());
                flash('error', $validator->firstError() ?? 'Check the form.');
                back($user !== null ? url('admin/users/edit/' . (int) $user['id']) : url('admin/users/create'));
            }
            $data = $validator->validated();
            $email = strtolower(trim((string) $data['email']));
            if ($db->first('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $user['id'] ?? 0]) !== null) {
                flash('error', 'That email is already in use.');
                back($user !== null ? url('admin/users/edit/' . (int) $user['id']) : url('admin/users/create'));
            }

            $roleId = (int) $data['role_id'];
            $role = $db->first('SELECT * FROM roles WHERE id = ?', [$roleId]);
            if ($role === null) {
                flash('error', 'Choose a valid role.');
                back($user !== null ? url('admin/users/edit/' . (int) $user['id']) : url('admin/users/create'));
            }
            if (!$isSelfRequest && (string) $role['slug'] === 'super-admin' && !(bool) (auth()->user()['is_super_admin'] ?? false)) {
                flash('error', 'Only a super admin can grant the super admin role.');
                back($user !== null ? url('admin/users/edit/' . (int) $user['id']) : url('admin/users/create'));
            }

            $payload = [
                'role_id' => $roleId,
                'name' => $data['name'],
                'email' => $email,
                'job_title' => $data['job_title'] ?? null,
                'phone' => $data['phone'] ?? null,
                'is_active' => $isSelfRequest ? (int) ($user['is_active'] ?? 1) : (int) ($data['is_active'] ?? 0),
            ];
            if (!empty($data['password'])) {
                $payload['password_hash'] = app()->security()->hashPassword((string) $data['password']);
                $payload['must_change_password'] = 0;
                $payload['failed_attempts'] = 0;
                $payload['locked_until'] = null;
            }
            $payload['updated_at'] = date('Y-m-d H:i:s');

            if ($user !== null) {
                $db->update('users', $payload, 'id = ?', [(int) $user['id']]);
                $this->audit('user.update', 'user', (int) $user['id'], ['email' => $email, 'role_id' => $roleId]);
                flash('success', 'User updated.');
                app()->redirect('admin/users');
            }
            $payload['created_at'] = date('Y-m-d H:i:s');
            $id = $db->insert('users', $payload);
            $this->audit('user.create', 'user', $id, ['email' => $email, 'role_id' => $roleId]);
            flash('success', 'User created. Share the temporary password securely.');
            app()->redirect('admin/users');
        }

        $roles = [];
        foreach ($db->select('SELECT id, name, slug FROM roles ORDER BY id') as $role) {
            $roles[(int) $role['id']] = (string) $role['name'];
        }
        $state = $this->formState($user ?? ['is_active' => 1, 'role_id' => 4]);

        return $this->page('users/form', [
            'user' => $user,
            'values' => $state['old'],
            'errors' => $state['errors'],
            'roles' => $roles,
            'isSelf' => $isSelf,
        ], [
            'title' => $user !== null ? 'Edit user' : 'New user',
            'subtitle' => $user !== null ? (string) $user['email'] : 'Grant the smallest role that lets the person do their job.',
            'actions' => [['label' => 'Back to users', 'url' => url('admin/users'), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'Users', 'url' => 'admin/users'], ['label' => $user !== null ? 'Edit' : 'New']]);
    }

    public function delete(?string $id = null): string
    {
        $this->guardMutation('users.delete');
        $user = $this->find((int) $id);
        if ((int) $user['id'] === (int) (auth()->id() ?? 0)) {
            flash('error', 'You cannot delete your own account.');
            back(url('admin/users'));
        }
        if ((int) $user['is_super_admin'] === 1) {
            $superAdmins = (int) app()->db()->scalar('SELECT COUNT(*) FROM users WHERE is_super_admin = 1 AND is_active = 1', [], 0);
            if ($superAdmins <= 1) {
                flash('error', 'The last super admin cannot be deleted.');
                back(url('admin/users'));
            }
        }
        app()->db()->delete('users', 'id = ?', [(int) $user['id']]);
        $this->audit('user.delete', 'user', (int) $user['id'], ['email' => $user['email']]);
        flash('success', 'User deleted.');
        app()->redirect('admin/users');
        return '';
    }

    private function find(int $id): array
    {
        $user = app()->db()->first('SELECT * FROM users WHERE id = ?', [$id]);
        if ($user === null) {
            throw new HttpException(404, 'User not found');
        }
        return $user;
    }
}
