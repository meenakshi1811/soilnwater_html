<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * The book seller account role: a shop that sells or donates books, uniforms and other school items
 * (Edu Exchange, in the Education Hub). It has the same account, approval and portal as schools
 * (an institutes row), with only its Books & Uniforms, enquiries and shop profile. Also the
 * permissions for its "Book Sellers" RBAC module (Roles & Permissions screen).
 */
return new class extends Migration
{
    private const ACTIONS = ['add', 'read', 'write', 'delete', 'approve'];

    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $roles = $this->roleValues();
            if (! in_array('book_seller', $roles, true)) {
                // (right after institute, keeping every role the column has now)
                $at = array_search('institute', $roles, true);
                array_splice($roles, $at === false ? count($roles) : $at + 1, 0, ['book_seller']);
                $this->setRoleValues($roles);
            }
        }

        foreach (self::ACTIONS as $action) {
            Permission::query()->firstOrCreate(['name' => 'book_sellers.'.$action, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', array_map(fn (string $action): string => 'book_sellers.'.$action, self::ACTIONS))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (DB::getDriverName() === 'mysql') {
            // (any book seller accounts become plain users, which the column still allows)
            DB::table('users')->where('role', 'book_seller')->update(['role' => 'user']);
            $this->setRoleValues(array_values(array_diff($this->roleValues(), ['book_seller'])));
        }
    }

    /** @return list<string> the users.role ENUM's values */
    private function roleValues(): array
    {
        $column = DB::selectOne("SHOW COLUMNS FROM users WHERE Field = 'role'");
        preg_match_all("/'([^']+)'/", (string) $column->Type, $matches);

        return $matches[1];
    }

    /** @param list<string> $roles */
    private function setRoleValues(array $roles): void
    {
        $list = implode(',', array_map(fn (string $role): string => "'".$role."'", $roles));
        DB::statement('ALTER TABLE users MODIFY role ENUM('.$list.") NOT NULL DEFAULT 'user'");
    }
};
