<?php
/**
 * Shared Sidebar Navigation
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}
?>
<aside class="sidebar" id="sidebar" aria-label="Main Navigation">
    <div class="sidebar-brand">
        <div class="brand-mark">EI</div>
        <div class="brand-text">
            <span class="brand-title">Exam Scheduler</span>
            <span class="brand-subtitle">Invigilator Admin</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul class="nav-list">
            <li>
                <a href="<?= e(route_url('dashboard')) ?>" class="nav-link <?= is_active_route('dashboard') ? 'active' : '' ?>">
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?= e(route_url('teachers/index')) ?>" class="nav-link <?= is_active_route('teachers') ? 'active' : '' ?>">
                    <span>Teachers</span>
                </a>
            </li>
            <li>
                <a href="<?= e(route_url('halls/index')) ?>" class="nav-link <?= is_active_route('halls') ? 'active' : '' ?>">
                    <span>Examination Halls</span>
                </a>
            </li>
            <li>
                <a href="<?= e(route_url('examinations/index')) ?>" class="nav-link <?= is_active_route('examinations') ? 'active' : '' ?>">
                    <span>Examination Schedule</span>
                </a>
            </li>
            <li>
                <a href="<?= e(route_url('assignments/index')) ?>" class="nav-link <?= is_active_route('assignments') ? 'active' : '' ?>">
                    <span>Duty Assignments</span>
                </a>
            </li>
            <li class="nav-group <?= is_active_route('reports') ? 'open' : '' ?>">
                <a href="<?= e(route_url('reports/examination_roster')) ?>" class="nav-link <?= is_active_route('reports') ? 'active' : '' ?>">
                    <span>Reports</span>
                </a>
                <ul class="nav-sublist">
                    <li>
                        <a href="<?= e(route_url('reports/examination_roster')) ?>" class="nav-sublink <?= current_route() === 'reports/examination_roster' ? 'active' : '' ?>">
                            Examination Roster
                        </a>
                    </li>
                    <li>
                        <a href="<?= e(route_url('reports/teacher_duties')) ?>" class="nav-sublink <?= current_route() === 'reports/teacher_duties' ? 'active' : '' ?>">
                            Teacher Duty Report
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>
</aside>
