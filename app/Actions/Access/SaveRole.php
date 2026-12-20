<?php

namespace App\Actions\Access;

use App\Models\Role;
use App\Models\User;
use App\Support\Permissions\GrantGuard;
use App\Support\Permissions\Names;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates, updates, copies or deletes a role together with the permissions
 * it holds.
 */
class SaveRole
{
    public function __construct(
        private GrantGuard $guard,
    ) {}

    /**
     * Save the role and record the permission changes in the audit log.
     *
     * @param  array{name: string, description?: string|null, color: string, permissions: list<string>}  $data
     */
    public function handle(User $actor, array $data, ?Role $role = null): Role
    {
        $this->guard->ensureCanGrantPermissions($actor, $data['permissions']);

        return DB::transaction(function () use ($actor, $data, $role): Role {
            $role ??= new Role(['guard_name' => config('auth.defaults.guard')]);
            $before = $role->exists ? $role->permissions->pluck('name')->all() : [];

            $role->fill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'color' => $data['color'],
            ])->save();

            $role->syncPermissions($data['permissions']);

            $granted = array_values(array_diff($data['permissions'], $before));
            $revoked = array_values(array_diff($before, $data['permissions']));

            if ($granted !== [] || $revoked !== []) {
                activity('access')
                    ->performedOn($role)
                    ->causedBy($actor)
                    ->event('permissions_updated')
                    ->withProperties(['granted' => $granted, 'revoked' => $revoked])
                    ->log("Updated permissions of role {$role->name}");
            }

            return $role;
        });
    }

    /**
     * Create a copy of the role with the same permissions, under a free
     * "Copy of …" name.
     */
    public function duplicate(User $actor, Role $role): Role
    {
        return $this->handle($actor, [
            'name' => $this->uniqueCopyName($role->name),
            'description' => $role->description,
            'color' => $role->color,
            'permissions' => Names::of($role->permissions),
        ]);
    }

    /**
     * Delete the role, unless it still has users.
     *
     * @return bool Whether the role was deleted
     */
    public function delete(Role $role): bool
    {
        if ($role->users()->exists()) {
            return false;
        }

        $role->delete();

        return true;
    }

    /**
     * Find a free "Copy of …" name for a duplicated role.
     */
    private function uniqueCopyName(string $name): string
    {
        $base = Str::limit("Copy of {$name}", 52, '');
        $candidate = $base;
        $counter = 2;

        while (Role::query()->where('name', $candidate)->exists()) {
            $candidate = "{$base} ({$counter})";
            $counter++;
        }

        return $candidate;
    }
}
