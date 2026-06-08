<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

/**
 * Navigation / Sidebar Menu Service
 * 
 * Builds the dynamic sidebar menu based on user roles from PORTAL_ROUTES.
 */
class MenuService
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    /**
     * Get menu items for the current user
     */
    public function getMenuItems(): array
    {
        $userId = AuthService::userId();
        if (!$userId) return [];

        // Get main menu items
        $mainSql = "SELECT PR.ROUTE_ID, PR.ROUTE_NAME, PR.ROUTE_ADDRESS, 
                           PR.ROUTE_SUBITEMS, PR.ROUTE_TYPE, PR.MAIN_ITEM_ID,
                           PR.PERIORITY, PR.ICON
                    FROM USERS_ROLES UR
                    JOIN PORTAL_ROUTES PR ON PR.ROUTE_ID = UR.ROUTE_ID
                    WHERE UR.USER_ID = :uid
                      AND UR.ROLE_STATUS = 'ALLOW'
                      AND PR.ROUTE_STATUS = 'NOT_BLOCK'
                      AND PR.ROUTE_TYPE = 'MAIN'
                    ORDER BY PR.PERIORITY";

        $mainItems = $this->oracle->select($mainSql, [':uid' => $userId]);

        // If Oracle RBAC returns fewer than 3 items (insufficient data), use full default menu
        if (empty($mainItems) || count($mainItems) < 3) {
            return $this->getDefaultMenu();
        }

        $menu = [];
        foreach ($mainItems as $item) {
            $menuItem = [
                'label' => $item['route_name'] ?? 'Unknown',
                'icon'  => $this->mapIcon($item['icon'] ?? '', $item['route_name'] ?? ''),
                'route' => $this->mapRouteAddress($item['route_address'] ?? ''),
                'type'  => 'link',
            ];

            // Check for sub-items
            if (!empty($item['route_subitems']) && $item['route_subitems'] !== 'N') {
                $subItems = $this->getSubItems($userId, $item['route_id']);
                if (!empty($subItems)) {
                    $menuItem['type'] = 'dropdown';
                    $menuItem['children'] = $subItems;
                }
            }

            $menu[] = $menuItem;
        }

        // Add settings and activity at the end
        $menu[] = [
            'label' => 'Activity',
            'icon'  => 'activity',
            'type'  => 'link',
            'route' => 'activity.index',
        ];

        return $menu;
    }

    /**
     * Get sub-items for a main menu item
     */
    private function getSubItems(int $userId, int $mainRouteId): array
    {
        $sql = "SELECT PR.ROUTE_ID, PR.ROUTE_NAME, PR.ROUTE_ADDRESS, PR.ICON
                FROM USERS_ROLES UR
                JOIN PORTAL_ROUTES PR ON PR.ROUTE_ID = UR.ROUTE_ID
                WHERE UR.USER_ID = :uid
                  AND UR.ROLE_STATUS = 'ALLOW'
                  AND PR.ROUTE_STATUS = 'NOT_BLOCK'
                  AND PR.MAIN_ITEM_ID = :mainId
                ORDER BY PR.PERIORITY";

        $items = $this->oracle->select($sql, [
            ':uid'    => $userId,
            ':mainId' => $mainRouteId,
        ]);

        if (empty($items)) {
            // Try alternative: check ROUTE_SUBITEMS field for comma-separated IDs
            return [];
        }

        return array_map(function ($item) {
            return [
                'label' => $item['route_name'] ?? 'Unknown',
                'route' => $this->mapRouteAddress($item['route_address'] ?? ''),
                'icon'  => $this->mapIcon($item['icon'] ?? '', $item['route_name'] ?? ''),
            ];
        }, $items);
    }

    /**
     * Map legacy route addresses to Laravel route names
     */
    private function mapRouteAddress(string $address): string
    {
        $mapping = [
            './index.php'           => 'dashboard',
            './dashboard.php'       => 'dashboard',
            './projects.php'        => 'projects.index',
            './projectOverview.php' => 'projects.overview',
            './projectplanning.php' => 'projects.planning',
            './workorder.php'       => 'projects.workorders',
            './addProject.php'      => 'projects.create',
            './molds.php'           => 'molds.index',
            './moldOverview.php'    => 'molds.overview',
            './moldProduction.php'  => 'molds.production',
            './Products.php'        => 'products.index',
            './ProductOverview.php' => 'products.overview',
            './qrParam.php'         => 'products.qr',
            './productionView.php'  => 'production.index',
            './ProductionActivity.php' => 'production.activity',
            './departProductionCompletion.php' => 'production.completion',
            './Hr.php'              => 'hr.index',
            './HrEmpAttendance.php' => 'hr.attendance',
            './HrEmpLeaves.php'     => 'hr.leaves',
            './HrEmpProjects.php'   => 'hr.employees',
            './complaints.php'      => 'complaints.index',
            './shipmentReport.php'  => 'shipment.reports',
            './dailyactivity.php'   => 'activity.index',
            './settings.php'        => 'settings.index',
        ];

        // Check mapping first
        foreach ($mapping as $legacy => $laravel) {
            if (stripos($address, $legacy) !== false) {
                return $laravel;
            }
        }

        // Fallback: build from address
        $clean = str_replace(['./', '.php'], '', $address);
        return strtolower(str_replace('/', '.', $clean));
    }

    /**
     * Map icon names
     */
    private function mapIcon(string $icon, string $label): string
    {
        if (!empty($icon)) return strtolower($icon);

        // Map by label
        $iconMap = [
            'dashboard' => 'dashboard',
            'projects'  => 'briefcase',
            'machines'  => 'cpu',
            'molds'     => 'box',
            'products'  => 'package',
            'production' => 'layers',
            'hr'        => 'users',
            'quality'   => 'shield',
            'complaints' => 'alert-circle',
            'shipment'  => 'truck',
            'activity'  => 'activity',
            'settings'  => 'settings',
        ];

        $lower = strtolower($label);
        foreach ($iconMap as $keyword => $ic) {
            if (str_contains($lower, $keyword)) return $ic;
        }

        return 'circle';
    }

    /**
     * Return a default menu when no RBAC data available
     */
    private function getDefaultMenu(): array
    {
        return [
            ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard', 'type' => 'link'],
            [
                'label' => 'Projects', 'icon' => 'briefcase', 'type' => 'dropdown',
                'children' => [
                    ['label' => 'All Projects', 'route' => 'projects.index', 'icon' => 'list'],
                    ['label' => 'Project Overview', 'route' => 'projects.overview', 'icon' => 'pie-chart'],
                    ['label' => 'Project Planning', 'route' => 'projects.planning', 'icon' => 'calendar'],
                    ['label' => 'Work Orders', 'route' => 'projects.workorders', 'icon' => 'clipboard-list'],
                    ['label' => 'Add New Project', 'route' => 'projects.create', 'icon' => 'plus'],
                ],
            ],
            [
                'label' => 'Machines', 'icon' => 'cpu', 'type' => 'dropdown',
                'children' => [
                    ['label' => 'All Machines', 'route' => 'machines.index', 'icon' => 'list'],
                    ['label' => 'Machine Overview', 'route' => 'machines.overview', 'icon' => 'bar-chart-2'],
                    ['label' => 'Maintenance', 'route' => 'machines.maintenance', 'icon' => 'tool'],
                    ['label' => 'Add Machine', 'route' => 'machines.create', 'icon' => 'plus'],
                ],
            ],
            [
                'label' => 'Molds', 'icon' => 'box', 'type' => 'dropdown',
                'children' => [
                    ['label' => 'All Molds', 'route' => 'molds.index', 'icon' => 'list'],
                    ['label' => 'Mold Overview', 'route' => 'molds.overview', 'icon' => 'bar-chart-2'],
                    ['label' => 'Mold Production', 'route' => 'molds.production', 'icon' => 'activity'],
                    ['label' => 'Add Mold', 'route' => 'molds.create', 'icon' => 'plus'],
                ],
            ],
            [
                'label' => 'Products', 'icon' => 'package', 'type' => 'dropdown',
                'children' => [
                    ['label' => 'All Products', 'route' => 'products.index', 'icon' => 'list'],
                    ['label' => 'Product Overview', 'route' => 'products.overview', 'icon' => 'pie-chart'],
                    ['label' => 'QR Codes', 'route' => 'products.qr', 'icon' => 'grid'],
                    ['label' => 'Add Product', 'route' => 'products.create', 'icon' => 'plus'],
                ],
            ],
            [
                'label' => 'Production', 'icon' => 'layers', 'type' => 'dropdown',
                'children' => [
                    ['label' => 'Production Overview', 'route' => 'production.index', 'icon' => 'bar-chart-2'],
                    ['label' => 'Activity Log', 'route' => 'production.activity', 'icon' => 'activity'],
                    ['label' => 'Completion', 'route' => 'production.completion', 'icon' => 'check-circle'],
                ],
            ],
            [
                'label' => 'HR Management', 'icon' => 'users', 'type' => 'dropdown',
                'children' => [
                    ['label' => 'Dashboard', 'route' => 'hr.index', 'icon' => 'dashboard'],
                    ['label' => 'Employees', 'route' => 'hr.employees', 'icon' => 'user-check'],
                    ['label' => 'Attendance', 'route' => 'hr.attendance', 'icon' => 'clock'],
                    ['label' => 'Leaves', 'route' => 'hr.leaves', 'icon' => 'calendar'],
                    ['label' => 'Recruitment', 'route' => 'hr.recruitment', 'icon' => 'user-plus'],
                ],
            ],
            [
                'label' => 'Quality Control', 'icon' => 'shield', 'type' => 'dropdown',
                'children' => [
                    ['label' => 'Dashboard', 'route' => 'quality.index', 'icon' => 'dashboard'],
                    ['label' => 'Parameters', 'route' => 'quality.parameters', 'icon' => 'sliders'],
                    ['label' => 'Reports', 'route' => 'quality.reports', 'icon' => 'file-text'],
                ],
            ],
            ['label' => 'Complaints', 'icon' => 'alert-circle', 'route' => 'complaints.index', 'type' => 'link'],
            ['label' => 'Shipment', 'icon' => 'truck', 'route' => 'shipment.index', 'type' => 'link'],
            ['label' => 'Activity', 'icon' => 'activity', 'route' => 'activity.index', 'type' => 'link'],
        ];
    }

    /**
     * Get user info for sidebar mini-profile
     */
    public function getUserInfo(): array
    {
        $user = AuthService::user();
        if (!$user) {
            return ['name' => 'Guest', 'role' => 'Visitor', 'avatar' => ''];
        }

        return [
            'name'   => $user['full_name'] ?? 'User',
            'role'   => $user['user_designation'] ?? 'Staff',
            'avatar' => 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name'] ?? 'User') . '&background=6366f1&color=fff&size=40&bold=true&font-size=0.35',
        ];
    }
}
