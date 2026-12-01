<?php
/**
 * Roles & permissions matrix.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;

final class RolesController extends AdminController
{
    protected string $activeKey = 'roles';

    public function index(): string
    {
        $db = app()->db();

        if ($this->isPost()) {
            $this->guardMutation('roles.manage');
            $roleId = (int) $this->input('role_id', 0);
            $role = $db->first('SELECT * FROM roles WHERE id = ?', [$roleId]);
            if ($role === null) {
                throw new HttpException(404, 'Role not found');
            }
            if ((string) $role['slug'] === 'super-admin') {
                flash('error', 'The super admin role always has every permission.');
                back(url('admin/roles?role=' . $roleId));
            }
            $permissionIds = array_map('intval', (array) $this->input('permissions', []));
            $db->delete('role_permissions', 'role_id = ?', [$roleId]);
            foreach ($permissionIds as $permissionId) {
                if ($permissionId > 0) {
                    try {
                        $db->insert('role_permissions', ['role_id' => $roleId, 'permission_id' => $permissionId]);
                    } catch (\Throwable) {
                        // duplicate rows are harmless
                    }
                }
            }
            $db->update('roles', ['updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$roleId]);
            $this->audit('role.permissions', 'role', $roleId, ['count' => count($permissionIds)]);
            app()->flushCache();
            flash('success', 'Permissions saved for ' . $role['name'] . '.');
            app()->redirect('admin/roles?role=' . $roleId);
        }

        $roles = $db->select('SELECT r.*, (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permission_count, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count FROM roles r ORDER BY r.id');
        $activeRole = (int) ($this->queryParam('role') ?? ($roles[0]['id'] ?? 0));
        $role = null;
        foreach ($roles as $candidate) {
            if ((int) $candidate['id'] === $activeRole) {
                $role = $candidate;
            }
        }
        $assigned = [];
        if ($role !== null) {
            foreach ($db->select('SELECT permission_id FROM role_permissions WHERE role_id = ?', [(int) $role['id']]) as $row) {
                $assigned[(int) $row['permission_id']] = true;
            }
        }
        $groups = [];
        foreach ($db->select('SELECT * FROM permissions ORDER BY group_name, name') as $permission) {
            $groups[(string) $permission['group_name']][] = $permission;
        }

        return $this->page('roles/index', [
            'roles' => $roles,
            'role' => $role,
            'groups' => $groups,
            'assigned' => $assigned,
        ], [
            'title' => 'Roles & permissions',
            'subtitle' => 'Least privilege by default. Changes apply the next time a user loads a screen.',
        ], [['label' => 'Roles']]);
    }
}
