<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Approvals\Database\Seeders\ApprovalsSeeder;
use Lasabro\Archive\Database\Seeders\ArchiveSeeder;
use Lasabro\Attendance\Database\Seeders\HrAttendanceSeeder;
use Lasabro\Billing\Database\Seeders\BillingSeeder;
use Lasabro\Clients\Database\Seeders\ClientsSeeder;
use Lasabro\Compliance\Database\Seeders\ComplianceSeeder;
use Lasabro\Core\Database\Seeders\CoreNavigationSeeder;
use Lasabro\Core\Database\Seeders\DepartmentScopeSeeder;
use Lasabro\Core\Database\Seeders\LanguageSeeder;
use Lasabro\Core\Database\Seeders\LookupSeeder;
use Lasabro\Core\Database\Seeders\MenuAndWidgetSeeder;
use Lasabro\Core\Database\Seeders\NavigationDeclarationSeeder;
use Lasabro\Core\Database\Seeders\PermissionSeeder;
use Lasabro\Files\Database\Seeders\FilesSeeder;
use Lasabro\Hr\Database\Seeders\HrEmployeeSeeder;
use Lasabro\Hr\Database\Seeders\HrSeeder;
use Lasabro\Leave\Database\Seeders\HrLeaveSeeder;
use Lasabro\Meetings\Database\Seeders\EventsExpensesSeeder;
use Lasabro\Meetings\Database\Seeders\EventsSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingBaselineAccessSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsAttendanceSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsCollabSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsFollowUpSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsMinutesSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsOnlineSeeder;
use Lasabro\Meetings\Database\Seeders\MeetingsSeeder;
use Lasabro\Payroll\Database\Seeders\HrPayrollExportSeeder;
use Lasabro\Payroll\Database\Seeders\HrPayrollRunSeeder;
use Lasabro\Payroll\Database\Seeders\HrPayrollSeeder;
use Lasabro\PluginManager\Database\Seeders\PluginManagerSeeder;
use Lasabro\Portal\Database\Seeders\PortalSeeder;
use Lasabro\Procurement\Database\Seeders\ProcurementFilesSeeder;
use Lasabro\Procurement\Database\Seeders\ProcurementInvoicesSeeder;
use Lasabro\Procurement\Database\Seeders\ProcurementOrdersSeeder;
use Lasabro\Procurement\Database\Seeders\ProcurementRfqSeeder;
use Lasabro\Procurement\Database\Seeders\ProcurementSeeder;
use Lasabro\Projects\Database\Seeders\ProjectsSeeder;
use Lasabro\Recruitment\Database\Seeders\HrRecruitmentSeeder;
use Lasabro\Reports\Database\Seeders\ReportsSeeder;
use Lasabro\Rules\Database\Seeders\CodesSeeder;
use Lasabro\Rules\Database\Seeders\RulesSeeder;
use Lasabro\ServiceDesk\Database\Seeders\ITOperationsSeeder;
use Lasabro\ServiceDesk\Database\Seeders\ServiceDeskFilesBotSeeder;
use Lasabro\ServiceDesk\Database\Seeders\ServiceDeskRolesSeeder;
use Lasabro\ServiceDesk\Database\Seeders\ServiceDeskSeeder;
use Lasabro\TimeTracking\Database\Seeders\TimeSeeder;
use Lasabro\Trips\Database\Seeders\HrTripSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LanguageSeeder::class,
            LookupSeeder::class,
            PermissionSeeder::class,
            CoreNavigationSeeder::class,     // the Core menu rows, before the other seeders add rows under them
            MenuAndWidgetSeeder::class,
            ServiceDeskSeeder::class,        // Case/chat lookups, bot knowledge, menu, widgets
            DemoOrganizationSeeder::class,   // generic demo tenant; remove for production installs
            ServiceDeskRolesSeeder::class,   // Widgets per role + admin phone (runs after roles exist)
            FilesSeeder::class,              // File lookups, classification levels, menu, widgets, role grants
            ServiceDeskFilesBotSeeder::class, // Support bot answer about deleting files
            ITOperationsSeeder::class,       // Assets, movements, access register, incidents, IT manager role
            ArchiveSeeder::class,            // Records, retention, disposal, legal references, records manager + compliance officer roles
            ComplianceSeeder::class,         // Backups, training, compliance calendar, audits
            ReportsSeeder::class,            // Reports menu and report permissions per role
            DepartmentScopeSeeder::class,    // Department access screen, scope permissions
            ApprovalsSeeder::class,          // Approvals menu, grants, default flows
            RulesSeeder::class,              // Rules menu and grants
            CodesSeeder::class,              // System rule sets with fixed keys
            ClientsSeeder::class,            // Clients menu and grants
            HrEmployeeSeeder::class,         // Employee master menu and grants
            ProjectsSeeder::class,
            TimeSeeder::class,
            BillingSeeder::class,
            PortalSeeder::class,             // Client portal lookups, permissions, menu
            HrSeeder::class,                 // HR lookups, permissions, hr_manager role, employment-change flow
            HrRecruitmentSeeder::class,      // Recruitment lookups, permissions, approval flows, onboarding template
            HrAttendanceSeeder::class,       // Attendance lookups, permissions, correction approval flow
            HrLeaveSeeder::class,
            HrTripSeeder::class,
            HrPayrollSeeder::class,          // Payroll lookups, permissions, menu (no rate or scheme is seeded)
            HrPayrollRunSeeder::class,       // Run / payslip lookups, stage permissions, menu
            HrPayrollExportSeeder::class,    // Export lookups and permissions (no layout or account is seeded)
            MeetingsSeeder::class,          // Meeting lookups, permissions, menu
            MeetingsAttendanceSeeder::class, // Attendance statuses and check-in methods
            MeetingsMinutesSeeder::class, // Minutes statuses, visibilities and the chair-approval flow
            MeetingsFollowUpSeeder::class, // Resolution and action statuses, follow-up menu
            EventsSeeder::class, // Event lookups, permissions, menu
            EventsExpensesSeeder::class, // Expense categories, statuses, approval flow
            ProcurementSeeder::class, // Procurement lookups, permissions, menu, approval flows
            ProcurementOrdersSeeder::class, // Purchase order statuses, receiving permission, flow
            ProcurementInvoicesSeeder::class, // Invoice statuses, permissions, menu
            ProcurementRfqSeeder::class, // RFQ statuses and menu
            ProcurementFilesSeeder::class, // File link types for quote and invoice documents
            MeetingsOnlineSeeder::class, // Online meeting lookups
            MeetingsCollabSeeder::class,
            MeetingBaselineAccessSeeder::class, // Every role may open its own meetings and decide its approvals
            PluginManagerSeeder::class,      // plugin manager permissions and menu
            PolishSeeder::class,             // currency list and menu icons
            NavigationDeclarationSeeder::class, // menu rows the plugins declare in resources/navigation.php; last, after every permission exists
        ]);
    }
}
