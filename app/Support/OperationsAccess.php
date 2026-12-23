<?php

namespace App\Support;

use App\Models\Account;
use Illuminate\Http\Request;

class OperationsAccess
{
    public const ROLES = ['owner' => 'Chủ quán', 'manager' => 'Quản lý', 'sales' => 'Bán hàng', 'kitchen' => 'Bếp', 'content' => 'Nội dung'];

    public static function role(?Account $account): ?string
    {
        return $account?->operational_role ?: ($account?->role === 'admin' ? 'owner' : null);
    }

    public static function allows(?Account $account, string $section, string $ability = 'view'): bool
    {
        $role = self::role($account);
        if ($role === 'owner') {
            return true;
        }
        $permissions = json_decode($account?->operation_permissions ?? '{}', true);
        if (isset($permissions[$section])) {
            $allowed = $permissions[$section];
            if (! in_array('view', $allowed, true)) {
                return false;
            }

            return in_array($ability, $allowed, true);
        }
        if ($role === 'manager') {
            return ! in_array($section, ['staff', 'settings', 'accounts']);
        }
        if ($role === 'sales') {
            return in_array($section, ['dashboard', 'orders', 'customers', 'payments', 'contacts']) && $ability !== 'export';
        }
        if ($role === 'kitchen') {
            return $section === 'kitchen';
        }

        return $role === 'content' && in_array($section, ['products', 'categories', 'content', 'media']);
    }

    public static function ability(Request $request, string $section): string
    {
        if ($request->segment(3) === 'export') {
            return 'export';
        }
        if ($request->isMethod('GET')) {
            return 'view';
        }
        if ($request->input('action') === 'payment') {
            return 'collect';
        }
        if ($request->input('action') === 'duplicate') {
            return 'create';
        }
        if ($section === 'contacts' && $request->input('status') === 'trash') {
            return 'delete';
        }
        if (in_array($section, ['settings', 'staff'])) {
            return 'configure';
        }
        if (($section === 'media' && $request->segment(3) === 'save') || ($section === 'promotions' && $request->segment(3) === 'save' && ! $request->filled('editing')) || ($section === 'content' && $request->input('action') === 'post_save' && ! $request->filled('post_id'))) {
            return 'create';
        }
        if (in_array($request->path(), ['formsanpham.php', 'formsanpham_nhom.php', 'form.php'])) {
            return 'create';
        }
        if ($request->segment(3) === 'them' || $request->segment(3) === 'new') {
            return 'create';
        }
        if ($request->segment(4) === 'xoa' || in_array($request->input('operation'), ['trash']) || $request->input('action') === 'delete') {
            return 'delete';
        }

        return 'write';
    }

    public static function navigation(?Account $account): array
    {
        return array_filter([
            'dashboard' => 'Tổng quan', 'orders' => 'Đơn hàng', 'kitchen' => 'Màn hình bếp',
            'products' => 'Sản phẩm', 'categories' => 'Danh mục', 'inventory' => 'Số lượng bán',
            'customers' => 'Khách hàng', 'promotions' => 'Khuyến mãi', 'payments' => 'Thanh toán / đối soát',
            'contacts' => 'Chăm sóc khách hàng', 'reports' => 'Báo cáo',
            'content' => 'Nội dung website', 'media' => 'Thư viện ảnh', 'staff' => 'Nhân viên / phân quyền',
            'settings' => 'Cài đặt', 'audit' => 'Nhật ký hoạt động',
        ], fn ($label, $section) => self::allows($account, $section), ARRAY_FILTER_USE_BOTH);
    }

    public static function groupedNavigation(?Account $account): array
    {
        $allowed = self::navigation($account);
        $groups = [
            'VẬN HÀNH' => ['dashboard', 'orders', 'kitchen'],
            'THỰC ĐƠN' => ['products', 'categories', 'inventory'],
            'KINH DOANH' => ['customers', 'promotions', 'payments', 'contacts', 'reports'],
            'HỆ THỐNG' => ['content', 'media', 'staff', 'settings', 'audit'],
        ];
        $result = [];
        foreach ($groups as $title => $keys) {
            $ordered = [];
            foreach ($keys as $key) {
                if (isset($allowed[$key])) {
                    $ordered[$key] = $allowed[$key];
                }
            }
            if ($ordered) {
                $result[$title] = $ordered;
            }
        }

        return $result;
    }

    public static function matrix(?Account $account): array
    {
        $matrix = [];
        foreach (['dashboard', 'orders', 'kitchen', 'products', 'categories', 'inventory', 'customers', 'payments', 'promotions', 'content', 'media', 'contacts', 'staff', 'reports', 'settings', 'audit', 'accounts', 'items'] as $section) {
            foreach (['view', 'create', 'write', 'delete', 'export', 'collect', 'configure'] as $ability) {
                $matrix[$section][$ability] = self::allows($account, $section === 'items' ? 'orders' : $section, $ability);
            }
        }

        return $matrix;
    }
}
