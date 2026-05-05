<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class AuthSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing('roles', 'permissionScopes');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'whatsapp_phone' => $this->whatsapp_phone,
            'is_active' => (bool) $this->is_active,
            'must_change_password' => (bool) $this->must_change_password,
            'must_complete_profile' => (bool) $this->must_complete_profile,
            'roles' => $this->roles->map(fn ($role) => [
                'name' => $role->name,
                'guard_name' => $role->guard_name,
            ])->values()->all(),
            'permissions' => $this->getAllPermissionNames(),
            'permission_scopes' => $this->permissionScopes->map(fn ($scope) => [
                'permission_name' => $scope->permission_name,
                'scope_key' => $scope->scope_key,
                'scope_value' => $scope->scope_value,
            ])->values()->all(),
            'records' => [
                'has_wali_kelas' => $this->homeroomAssignments()->exists(),
                'has_guru' => $this->teacherAssignments()->exists(),
                'has_kitab_reading_examiner' => $this->kitabReadingExaminerAssignments()->exists(),
            ],
        ];
    }
}
