<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\BudgetType;
use App\Models\DailyProduction;
use App\Models\Grpo;
use App\Models\History;
use App\Models\Incoming;
use App\Models\Migi;
use App\Models\Powitheta;
use App\Models\ProductionPlan;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DemoSeeder extends Seeder
{
    private array $projects = ['017C', '021C', '022C', '025C', '026C', 'APS', '023C'];

    private array $demoProjects = ['017C', '021C', '022C', '025C', 'APS'];

    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => 'upload_data', 'guard_name' => 'web']);
        $superadmin = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $superadmin->givePermissionTo('upload_data');
        $userRole->givePermissionTo('upload_data');

        foreach ($this->projects as $code) {
            Project::firstOrCreate(
                ['code' => $code],
                ['name' => 'Project '.$code, 'is_active' => true]
            );
        }

        $this->seedBudgetTypes();
        $this->seedDemoUser($superadmin);
        $this->seedBudgets();
        $this->seedHistories();
        $this->seedPowitheta();
        $this->seedGrpo();
        $this->seedIncomingMigi();
        $this->seedDailyProduction();
        $this->seedProductionPlans();
    }

    private function seedBudgetTypes(): void
    {
        BudgetType::query()->updateOrCreate(['id' => 2], [
            'name' => 'reguler',
            'display_name' => 'Regular Budget',
        ]);
        BudgetType::query()->updateOrCreate(['id' => 8], [
            'name' => 'capex',
            'display_name' => 'CAPEX',
        ]);
    }

    private function seedBudgets(): void
    {
        $year = (int) now()->year;

        foreach (range(1, 12) as $month) {
            $date = Carbon::create($year, $month, 1)->format('Y-m-d');
            foreach ($this->demoProjects as $index => $project) {
                Budget::query()->updateOrCreate(
                    [
                        'date' => $date,
                        'budget_type_id' => 2,
                        'project_code' => $project,
                    ],
                    [
                        'amount' => 500_000_000 + ($index * 75_000_000) + ($month * 10_000_000),
                        'remarks' => 'Demo regular budget',
                    ]
                );

                if (in_array($project, ['025C', '017C'], true)) {
                    Budget::query()->updateOrCreate(
                        [
                            'date' => $date,
                            'budget_type_id' => 8,
                            'project_code' => $project,
                        ],
                        [
                            'amount' => 120_000_000 + ($index * 25_000_000),
                            'remarks' => 'Demo CAPEX budget',
                        ]
                    );
                }
            }
        }
    }

    private function seedHistories(): void
    {
        $currentYear = (int) now()->year;
        $currentMonth = (int) now()->month;
        $monthDate = Carbon::create($currentYear, $currentMonth, 1)->format('Y-m-d');

        foreach ($this->demoProjects as $index => $project) {
            $poSent = 280_000_000 + ($index * 45_000_000);
            $grpo = (int) ($poSent * (0.55 + ($index * 0.08)));

            History::query()->updateOrCreate(
                [
                    'date' => $monthDate,
                    'periode' => 'monthly',
                    'gs_type' => 'po_sent',
                    'project_code' => $project,
                ],
                ['amount' => $poSent, 'remarks' => 'Demo monthly PO sent']
            );

            History::query()->updateOrCreate(
                [
                    'date' => $monthDate,
                    'periode' => 'monthly',
                    'gs_type' => 'grpo_amount',
                    'project_code' => $project,
                ],
                ['amount' => $grpo, 'remarks' => 'Demo monthly GRPO']
            );

            History::query()->updateOrCreate(
                [
                    'date' => $monthDate,
                    'periode' => 'monthly',
                    'gs_type' => 'incoming_qty',
                    'project_code' => $project,
                ],
                ['amount' => 12_000 + ($index * 900), 'remarks' => 'Demo incoming qty']
            );

            History::query()->updateOrCreate(
                [
                    'date' => $monthDate,
                    'periode' => 'monthly',
                    'gs_type' => 'outgoing_qty',
                    'project_code' => $project,
                ],
                ['amount' => 10_500 + ($index * 800), 'remarks' => 'Demo outgoing qty']
            );
        }

        for ($year = $currentYear - 4; $year <= $currentYear; $year++) {
            $yearDate = Carbon::create($year, 1, 1)->format('Y-m-d');
            foreach ($this->demoProjects as $index => $project) {
                $yearlyBudget = 4_000_000_000 + ($index * 500_000_000) + (($year - ($currentYear - 4)) * 200_000_000);
                $yearlyPo = (int) ($yearlyBudget * (0.65 + ($index * 0.05)));
                $yearlyGrpo = (int) ($yearlyPo * 0.72);

                foreach ([
                    ['gs_type' => 'budget', 'amount' => $yearlyBudget],
                    ['gs_type' => 'po_sent', 'amount' => $yearlyPo],
                    ['gs_type' => 'grpo_amount', 'amount' => $yearlyGrpo],
                    ['gs_type' => 'incoming_qty', 'amount' => 140_000 + ($index * 12_000)],
                    ['gs_type' => 'outgoing_qty', 'amount' => 120_000 + ($index * 10_000)],
                ] as $row) {
                    History::query()->updateOrCreate(
                        [
                            'date' => $yearDate,
                            'periode' => 'yearly',
                            'gs_type' => $row['gs_type'],
                            'project_code' => $project,
                        ],
                        ['amount' => $row['amount'], 'remarks' => 'Demo yearly snapshot']
                    );
                }
            }
        }
    }

    private function seedPowitheta(): void
    {
        $deliveryDate = now()->format('Y-m-d');

        foreach ($this->demoProjects as $index => $project) {
            Powitheta::query()->create([
                'po_no' => 'PO-DEMO-REG-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'create_date' => now()->subDays(20)->format('Y-m-d'),
                'posting_date' => now()->subDays(18)->format('Y-m-d'),
                'vendor_code' => 'V'.(1000 + $index),
                'vendor_name' => 'Demo Vendor '.$project,
                'item_code' => 'RM-'.($index + 10),
                'description' => 'Demo material '.$project,
                'uom' => 'EA',
                'qty' => 100 + ($index * 5),
                'unit_no' => 'U-01',
                'project_code' => $project,
                'dept_code' => '40',
                'po_currency' => 'IDR',
                'unit_price' => 250_000,
                'item_amount' => 180_000_000 + ($index * 35_000_000),
                'po_status' => 'Open',
                'po_delivery_status' => 'Delivered',
                'po_delivery_date' => $deliveryDate,
                'budget_type' => 'REG',
                'batch' => 1,
            ]);
        }

        Powitheta::query()->create([
            'po_no' => 'PO-DEMO-CPX-001',
            'create_date' => now()->subDays(10)->format('Y-m-d'),
            'posting_date' => now()->subDays(8)->format('Y-m-d'),
            'vendor_code' => 'V2000',
            'vendor_name' => 'CAPEX Supplier',
            'item_code' => 'EQ-9001',
            'description' => 'Demo CAPEX equipment',
            'uom' => 'EA',
            'qty' => 1,
            'unit_no' => 'U-02',
            'project_code' => '025C',
            'dept_code' => '60',
            'po_currency' => 'IDR',
            'unit_price' => 95_000_000,
            'item_amount' => 95_000_000,
            'po_status' => 'Open',
            'po_delivery_status' => 'Delivered',
            'po_delivery_date' => $deliveryDate,
            'budget_type' => 'CPX',
            'batch' => 1,
        ]);
    }

    private function seedGrpo(): void
    {
        $today = now()->format('Y-m-d');

        foreach ($this->demoProjects as $index => $project) {
            $poAmount = 150_000_000 + ($index * 30_000_000);
            Grpo::query()->create([
                'po_no' => 'PO-GRPO-'.($index + 1),
                'po_date' => now()->subDays(25)->format('Y-m-d'),
                'po_delivery_date' => $today,
                'po_delivery_status' => 'Delivered',
                'grpo_no' => 'GRPO-'.($index + 100),
                'grpo_date' => $today,
                'vendor_code' => 'V'.(1000 + $index),
                'item_code' => 'RM-'.($index + 20),
                'description' => 'GRPO demo item',
                'uom' => 'EA',
                'qty' => 80 + $index,
                'unit_no' => 'U-01',
                'project_code' => $project,
                'dept_code' => '50',
                'grpo_currency' => 'IDR',
                'unit_price' => 200_000,
                'item_amount' => (int) ($poAmount * 0.7),
            ]);
        }
    }

    private function seedIncomingMigi(): void
    {
        $postingDate = now()->format('Y-m-d');

        foreach ($this->demoProjects as $index => $project) {
            Incoming::query()->create([
                'posting_date' => $postingDate,
                'doc_type' => 'IN',
                'doc_no' => 'IN-'.($index + 1),
                'project_code' => $project,
                'dept_code' => '40',
                'item_code' => 'RM-IN-'.($index + 1),
                'qty' => 5000 + ($index * 400),
                'uom' => 'TON',
                'batch' => 1,
            ]);

            Migi::query()->create([
                'posting_date' => $postingDate,
                'doc_type' => 'OUT',
                'doc_no' => 'OUT-'.($index + 1),
                'project_code' => $project,
                'dept_code' => '40',
                'item_code' => 'RM-OUT-'.($index + 1),
                'qty' => 4200 + ($index * 350),
                'uom' => 'TON',
            ]);
        }
    }

    private function seedDailyProduction(): void
    {
        $userId = User::query()->value('id');
        $start = now()->startOfMonth();

        foreach (range(0, 6) as $dayOffset) {
            $date = $start->copy()->addDays($dayOffset)->format('Y-m-d');
            foreach (['017C', '021C', '025C'] as $index => $project) {
                DailyProduction::query()->updateOrCreate(
                    ['date' => $date, 'project' => $project],
                    [
                        'day_shift' => 1200 + ($index * 150) + ($dayOffset * 20),
                        'night_shift' => 1100 + ($index * 120) + ($dayOffset * 15),
                        'mtd_ff_actual' => 92 + $index,
                        'mtd_ff_plan' => 95,
                        'created_by' => $userId,
                    ]
                );
            }
        }
    }

    private function seedProductionPlans(): void
    {
        $year = (int) now()->year;
        $month = (int) now()->month;

        foreach (['017C', '021C', '025C', 'APS'] as $index => $project) {
            ProductionPlan::query()->updateOrCreate(
                [
                    'year' => $year,
                    'month' => $month,
                    'project' => $project,
                    'product' => 'ob',
                ],
                [
                    'uom' => 'ton',
                    'qty' => (string) (65000 + ($index * 8000)),
                ]
            );
        }
    }

    private function seedDemoUser(Role $superadmin): void
    {
        $user = User::query()->updateOrCreate(
            ['username' => 'demo'],
            [
                'name' => 'Demo User',
                'email' => 'demo@arka.local',
                'project_code' => '017C',
                'password' => Hash::make('password'),
                'is_active' => 1,
            ]
        );

        $user->syncRoles([$superadmin->name]);

        DB::table('daily_productions')->whereNull('created_by')->update(['created_by' => $user->id]);
    }
}