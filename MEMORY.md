**Purpose**: AI's persistent knowledge base for project context and learnings
**Last Updated**: 2026-10-20

## Memory Maintenance Guidelines

### Structure Standards

-   Entry Format: ### [ID] [Title (YYYY-MM-DD)] ✅ STATUS
-   Required Fields: Date, Challenge/Decision, Solution, Key Learning
-   Length Limit: 3-6 lines per entry (excluding sub-bullets)
-   Status Indicators: ✅ COMPLETE, ⚠️ PARTIAL, ❌ BLOCKED

### Content Guidelines

-   Focus: Architecture decisions, critical bugs, security fixes, major technical challenges
-   Exclude: Routine features, minor bug fixes, documentation updates
-   Learning: Each entry must include actionable learning or decision rationale
-   Redundancy: Remove duplicate information, consolidate similar issues

### File Management

-   Archive Trigger: When file exceeds 500 lines or 6 months old
-   Archive Format: `memory-YYYY-MM.md` (e.g., `memory-2025-01.md`)
-   New File: Start fresh with current date and carry forward only active decisions

---

## Project Memory Entries

### [026] Staging SAP dedupe includes line_num (2026-10-20) ✅ COMPLETE

**Challenge**: GRPO/MIGI/Incoming sync skipped document lines when multiple rows shared the same item code (e.g. GRPO 260507628 / CONSIGNMENT).

**Solution**: Store SAP `LineNum` as `line_num`; extend `StagingModuleDedupe::grpoRowExists` / `migiStyleRowExists` to match on line; null `line_num` preserves legacy duplicate detection for rows imported before the column existed.

**Key Learning**: Natural keys for SAP document lines must include line number, not item code alone.

---

### [025] Export Center SAP report modules via OUQR (2026-10-01) ✅ COMPLETE

**Challenge**: Add 11 PRC/Logistik SAP reports to Export Center without duplicating SQL in ARK-GS; dev has no `sqlsrv`, so behavior must be unit-tested with mocked `sap_sql`.

**Solution**: `SapReportModules` (11 codes, `ouqr_key` 836–856), `SapQueryRepository::definition/run` (read `OUQR`, `str_replace` `[%0]`/`[%1]`, strip trailing `FOR BROWSE`, normalize rows). Controller runs each selected SAP query once into `$sapRowData` before row-limit check and workbook build.

**Key Learning**: SAP report #10 (`sap10`, key 845) has `uses_date_range = false`; inventory SQL has no date tokens. Row cap 150k applies to ARK-GS counts plus SAP row counts combined.

---

### [024] Inventory Summary page — read-only KPIs/charts/pivots from latest successful snapshot (2026-09-29) ✅ COMPLETE

**Challenge**: Build the web page for the inventory feature on top of the already-verified data layer (`InventorySnapshot`/`InventoryItem`), with zero SAP queries at page load, and correct behavior when the latest snapshot failed or no successful snapshot exists at all.

**Solution**: `InventorySummaryController::index()` picks the latest `status = success` snapshot as the only source of KPI/chart/pivot numbers, and separately checks the absolute latest snapshot row (any status) to decide whether to pass a `warningMessage` to the view — covers "latest run failed, older success exists" and "no success ever" as distinct, correctly-worded messages. Reused the existing `dashboard.daily.index` pattern for `small-box` KPIs and `public/adminlte/plugins/chart.js/Chart-4.js` (the real v4.4.9 build — `chart.js/Chart.min.js` used elsewhere in the app is actually v2.9.4 despite some pages already using v3/v4-style options against it).

**Key Learning**: `public/adminlte/plugins/chart.js/Chart.min.js` is Chart.js **v2.9.4** (not v3/v4) even though `dashboard/monthly/index.blade.php` already calls it with v3/v4-only option shapes (`scales.y`, `plugins.tooltip`) — Chart.js v2 silently ignores those unknown keys instead of erroring, so that page's tooltip/title customizations never actually apply. `Chart-4.js` in the same folder is the real v4.4.9 build (used by `dashboard.daily.index`); new Chart.js pages in this app should load that file, not `Chart.min.js`.

---

### [023] Inventory snapshot data layer — SAP sum precision + dev sqlsrv workaround (2026-09-29) ✅ COMPLETE

**Challenge**: Build `inventory_snapshots`/`inventory_items`/`item_categories` tables, models, `SapInventoryRepository`, `ItemCategoryResolver`, and `inventory:snapshot-from-sap`/`inventory:prune-snapshots` commands (data layer only, no controller/view/route), then verify against 8,742 real SAP rows on a dev machine with no `sqlsrv` extension.

**Solution**: Summed `total_value` with `bcmath` (string-based, truncate once to 2 decimals) instead of float+`round()` — matches DDS's own truncation convention exactly at `42387073313.63` (native float summation drifts to `42387073313.63463` vs. the exact `42387073313.6352`, and isn't guaranteed reproducible across row order/PHP builds even though `round()` on that drifted value happens to also land on `.63` here). `ItemCategoryResolver` caches the `item_categories` prefix map as a **private instance property**, never static, per spec. To test without `sqlsrv`, bound `SapInventoryRepository` to a subclass overriding the new protected `fetchRawRows()` hook, reading a pre-fetched `/tmp/inventory_sap_rows.json` fixture (8,742 rows) via a one-off `/tmp` script (deleted after use).

**Key Learning**: When summing many decimal SAP values that will be stored in a `decimal(N,2)` column, sum first at high precision then truncate once at the end — per-row rounding-then-summing or float+round() both drift from the "correct" total by a cent on real data. `SapInventoryRepository::fetchAll()` is split into `fetchRawRows()` (protected, DB-specific) + `normalizeRow()` (protected, mapping logic) specifically so tests/dev harnesses can override only the data source.

---

### [022] Kernel schedule slots + monthly history CLI + monthly budget sum (2026-04-30) ✅ COMPLETE

**Challenge**: Align ops expectations (06:05/12:05 POWITHETA, staging +5 min, month-end history capture at 23:45); fix **022C**-style Budget mismatch Daily vs Monthly; expose **Generate Monthly Histories** via CLI.

**Solution**: **`Kernel`**: `powitheta:refresh-from-sap --scheduled` at **06:05**/**12:05**, `staging-modules:sync-from-sap --scheduled` at **06:10**/**12:10** when flags allow; **`history:generate-monthly`** at **23:45** on **`now()->day === daysInMonth`** (month-end). Wall times fixed in **`Kernel`**; JSON toggles **`enabled`** / **`staging_modules_enabled`** / SAP date payload. **`MonthlyHistoryCaptureService`** shared by **`HistoryController::generate_monthly`** and Artisan. **`MonthlyHistoryController`**: **`sum('amount')`** on REG/CAPEX budget (not **`first()`**).

**Key Learning**: JSON **`sync_times`** no longer drives cron until UI is rewired—document in admin if operators rely on it. **`history:generate-monthly`** does not write **`budgets`**; Budget on monthly REGULER UI still reads **`budgets`**.

---

### [021] GRPO / MIGI / Incoming scheduled SAP sync with dedupe (2026-03-25) ✅ COMPLETE

**Challenge**: Run automatic SAP sync for GRPO, MIGI, Incoming on same schedule as POWITHETA without truncating; avoid duplicate rows on repeat runs.

**Solution**: `dedupe=1` on JSON sync inserts only if natural key missing — GRPO: `po_no`+`grpo_no`+`item_code`; MIGI/Incoming: `posting_date`+`doc_type`+`doc_no`+`item_code`+`project_code`+`dept_code`. `staging-modules:sync-from-sap --scheduled` (Jan 1→today) runs three modules sequentially, skip-and-continue on failure; `staging_module_sync_histories` + `staging_modules_enabled` in `powitheta_schedule.json`; MySQL prefixed composite indexes for EXISTS lookups.

**Key Learning**: Manual modal sync unchanged (no `dedupe`); scheduled path uses `Request` + controller `sync_from_sap` with `Accept: application/json`.

---

### [020] App timezone WITA + POWITHETA scheduled sync (2026-03-25) ✅ COMPLETE — superseded timings [022]

**Challenge**: Scheduled POWITHETA runs must align with business wall-clock in WITA, not UTC.

**Solution**: `config/app.php` uses `env('APP_TIMEZONE', 'Asia/Makassar')` (WITA). `.env` sets `APP_TIMEZONE=Asia/Makassar`. OS runs `php artisan schedule:run` every minute. **`[022]`**: POWITHETA slots are **06:05**/**12:05** WITA (fixed in `Kernel`).

**Key Learning**: `dailyAt()` uses `config('app.timezone')`. JSON **`enabled`**/`staging`/SAP-range settings still apply; POWITHETA **clock** is **`Kernel`** as of **2026-04-30** — see `docs/planned-powitheta-scheduled-sync.md`.

---

### [001] ARK-GS Comprehensive System Analysis (2025-01-16) ✅ COMPLETE

**Challenge**: Analyze and document the complete ARK-GS (ARK Global System) ERP architecture and business logic for industrial operations management.

**Solution**: Conducted comprehensive codebase analysis covering 33 controllers, 14 models, 23 database migrations, and complete business workflow understanding. Documented system architecture, technology stack, data flows, and architectural decisions.

**Key Learning**: ARK-GS is a sophisticated ERP system handling procurement (POWITHETA/SAP integration), production tracking (daily production with shift management), goods receipt processing (GRPO), material management (MIGI/INCOMING), and financial management (budget tracking). System uses Laravel 8.75+ with AdminLTE, Spatie permissions, and Laravel Excel for data processing. Architecture follows MVC pattern with batch-based data imports and normalized purchase order structures.

---

### [002] Multi-Modal Data Processing Architecture (2025-01-16) ✅ COMPLETE

**Challenge**: Understanding complex data import/export workflows for SAP system integration and production tracking.

**Solution**: Identified four main data processing modules: POWITHETA (PO data from SAP), GRPO (goods receipt), MIGI (material issues), INCOMING (incoming materials). Each module supports Excel import/export, batch processing, and conversion to normalized structures.

**Key Learning**: System handles both legacy SAP data (flattened structure) and modern normalized data structures. Batch processing enables data versioning and rollback capabilities. Production tracking includes shift-based operations with MTD (Month-to-Date) calculations for limestone and shalestone processing.

---

### [003] Role-Based Access Control Implementation (2025-01-16) ✅ COMPLETE

**Challenge**: Understanding security and access control mechanisms across multiple business modules.

**Solution**: System uses Spatie Laravel Permission package with role-based access control. Users can be assigned to specific projects via project_code field. Authentication handled by Laravel Sanctum with CSRF protection and middleware-based route protection.

**Key Learning**: RBAC system supports multi-project isolation where users can only access their assigned project data. Admin functions are restricted with proper middleware protection. System maintains audit trails through user tracking in production and budget management.

---

### [004] Dashboard and Reporting Architecture (2025-01-16) ✅ COMPLETE

**Challenge**: Understanding complex dashboard system with multiple views and real-time data aggregation.

**Solution**: Identified four main dashboard types: Daily (real-time operational metrics), Monthly (performance analytics), Yearly (annual trends), and Other (specialized business unit views). Dashboard system integrates Chart.js for visualizations and DataTables for dynamic data presentation.

**Key Learning**: Dashboard system provides comprehensive business intelligence with CAPEX vs Regular budget tracking, production performance metrics, and financial reporting. System supports both real-time data aggregation and historical trend analysis with export capabilities to Excel and PDF formats.

---

### [005] Yearly Dashboard Phase 1 Critical Fixes (2025-01-16) ✅ COMPLETE

**Challenge**: Multiple critical issues in yearly dashboard: incorrect breadcrumb navigation, missing project 025C from all analytics, poor mobile responsiveness, and lack of export functionality.

**Solution**: Fixed breadcrumb bug from "dashboard / monthly" to "dashboard / yearly". Added project 025C to both YearlyIndexController and YearlyHistoryController include_projects arrays. Implemented responsive design with Select2 dropdowns, loading indicators, collapsible cards, and info boxes. Created comprehensive export functionality supporting Excel, PDF, and CSV formats with backend controller methods and frontend modal interface.

**Key Learning**: Project inclusion is controlled by hardcoded arrays in controller properties - must update both current year (YearlyIndexController::$include_projects) and historical year (YearlyHistoryController::$include_projects) controllers to ensure complete data coverage. Export functionality requires separate backend routes and proper CSRF token handling for form submission.

---

### [006] ApexCharts Interactive Visualization Implementation (2025-01-16) ✅ COMPLETE

**Challenge**: Transform text-based yearly dashboard into interactive visual analytics platform with professional charts for better data comprehension and stakeholder presentations.

**Solution**: Integrated ApexCharts v3.45.1 library and created seven comprehensive chart types: (1) Budget Performance Bar Chart comparing Budget vs PO Sent, (2) Budget Distribution Donut Chart showing percentage breakdown, (3) GRPO Completion Rate Bar Chart with color-coded performance indicators, (4) GRPO Gauge Chart displaying overall completion percentage, (5) NPI Production Index Bar Chart comparing incoming/outgoing quantities, (6) NPI Scatter Chart for production flow analysis, (7) Radar Chart providing 360° multi-metric performance view. Implemented individual chart export functionality, interactive tooltips, zoom/pan capabilities, and responsive design.

**Key Learning**: Chart library initialization must occur after jQuery loads - solved by moving scripts to @section('scripts') instead of inline. Data transformation from backend requires proper JSON encoding with {!! json_encode() !!} to prevent HTML entity issues. Chart instances should be stored globally for export functionality. Indonesian number formatting requires custom tooltip formatters using toLocaleString('id-ID'). ApexCharts provides excellent out-of-box interactivity but requires careful color coding for usability (red < 80%, yellow 80-95%, green > 95% for completion rates).

---

### [007] Monthly Dashboard Project 025C Inclusion (2025-01-16) ✅ COMPLETE

**Challenge**: Project 025C was missing from monthly dashboard reports despite having valid data in the database. Same hardcoded array issue discovered in yearly dashboard also affected monthly dashboard.

**Solution**: Updated MonthlyHistoryController::$include_projects array on line 11 to include '025C'. Also updated TestController for consistency. Verified database contains valid September 2025 data for project 025C (PO Sent: IDR 594,135.97K, Budget: IDR 317,035.90K, GRPO: IDR 354,459.17K, NPI: 4,143 in / 2,583 out).

**Key Learning**: Project inclusion issue exists across multiple dashboard controllers (yearly, monthly, daily). After fixing yearly dashboard, must systematically check all dashboard-related controllers. Used grep search to identify all controllers with $include_projects arrays. Found and fixed MonthlyHistoryController and TestController. All dashboard controllers now consistently include project 025C: YearlyIndexController, YearlyHistoryController, MonthlyHistoryController, NpiController, GrpoIndexController, BudgetController, CapexController, TestController.

---

### [008] Monthly Dashboard UI Enhancement with Visual Performance Indicators (2025-01-16) ✅ COMPLETE

**Challenge**: Monthly dashboard tables displayed raw data without visual context, making it difficult to quickly identify performance issues, trends, or critical metrics. Tables lacked visual hierarchy and status indicators.

**Solution**: Implemented comprehensive visual performance indicator system across all monthly dashboard tables. Added color-coded status icons (check-circle, exclamation-triangle, times-circle), progress bars showing performance metrics with dynamic colors (green >95%, info 80-95%, warning 60-80%, danger <60%), status badges with descriptive labels (Excellent, Good, Attention, Critical), and enhanced table headers with gradient backgrounds. Created five-tier color coding system for budget performance and GRPO completion. Added contextual help with popover on NPI explaining the metric calculation. Implemented striped table styling with hover effects for better readability.

**Key Learning**: Visual indicators significantly improve data comprehension - users can instantly identify issues without reading numbers. Progress bars work best when showing percentage completion with color coding. Status badges should use descriptive text not just colors for accessibility. Tooltips provide essential context without cluttering the UI. For over-budget items (>100%), display dual progress bars (solid + striped) to show the excess amount visually. AdminLTE gradient backgrounds (bg-gradient-info, bg-gradient-warning) provide professional polish to table headers.

---

### [009] Monthly Dashboard Interactive ApexCharts Implementation (2025-01-16) ✅ COMPLETE

**Challenge**: Monthly dashboard lacked interactive visualizations to complement the enhanced visual indicators. Needed consistent charting approach across yearly and monthly dashboards for unified user experience.

**Solution**: Integrated ApexCharts v3.45.1 into monthly dashboard with four comprehensive chart types: (1) Budget Performance Bar Chart comparing Budget vs PO Sent for all projects, (2) Budget Distribution Donut Chart showing percentage breakdown, (3) GRPO Completion Rate Bar Chart with dynamic color coding based on completion percentage, (4) NPI Production Index Bar Chart comparing incoming/outgoing quantities. Implemented individual chart export to PNG, Indonesian number formatting in tooltips, responsive design, and proper script loading after jQuery initialization.

**Key Learning**: Reusing same charting library (ApexCharts) across different dashboards creates consistency and reduces learning curve. Monthly charts require similar but adapted configurations from yearly charts - smaller datasets mean simpler aggregations. Chart initialization timing is critical - must wait for both jQuery and ApexCharts to load before calling render methods. Export functionality works identically across dashboards when using same library. Color coordination between table indicators and charts (green=good, yellow=warning, red=critical) reinforces visual language consistency.

---

### [010] Project 026C Addition to All Dashboards (2025-10-29) ✅ COMPLETE

**Challenge**: New project 026C needed to be added to all dashboard controllers to ensure complete data visibility across daily, monthly, and yearly dashboards.

**Solution**: Systematically updated $include_projects arrays in nine controllers: CapexController (line 12), GrpoIndexController (line 11), NpiController (line 12), BudgetController (line 12 and methods at lines 17, 58, 89), YearlyIndexController (line 15), YearlyHistoryController (line 11), MonthlyHistoryController (line 11), DashboardMonthlyController (lines 24, 89), and TestController (line 13). Each controller now includes '026C' in the project list array following '025C' and before 'APS'.

**Key Learning**: Project visibility is controlled by hardcoded $include_projects arrays across multiple dashboard controllers. When adding new projects, must systematically update all dashboard-related controllers to ensure consistency. The pattern established: projects are listed in numeric order (017C, 021C, 022C, 025C, 026C) followed by alphabetic codes (APS, 023C). Use grep to find all $include_projects arrays: `grep -r "include_projects" app/Http/Controllers`. Browser-based testing confirmed the changes work correctly before documentation updates.

---

### [011] NPI Index Logic Correction and Monthly Dashboard Layout Optimization (2025-10-29) ✅ COMPLETE

**Challenge**: User feedback revealed NPI (Net Production Index) logic was inverted - lower index values should indicate better efficiency (less material waste), not higher values. Additionally, monthly dashboard cards needed full-width layout for better visibility and readability.

**Solution**: Corrected NPI status thresholds in resources/views/dashboard/monthly/npi.blade.php: changed from >= comparisons to <= comparisons (Excellent: ≤0.85, Good: ≤1.0, Average: ≤1.2, Below Target: ≤1.5, Critical: >1.5). Updated tooltip text to clarify "Lower is better - less material input needed for same output". Modified resources/views/dashboard/monthly/new_display.blade.php to change all four card sections from col-lg-6 (half-width) to col-12 (full-width), stacking REGULER, PO SENT vs GRPO, NPI Index, and CAPEX vertically.

**Key Learning**: Domain-specific metrics require validation with business users - mathematical logic may seem counterintuitive but reflects actual operational meaning. For NPI (Incoming/Outgoing ratio), lower values indicate better production efficiency as less raw material input is needed. Dashboard layout preferences vary by use case: side-by-side cards work for quick comparison, full-width cards provide better visibility for detailed data tables. Bootstrap grid system makes it easy to switch between layouts by changing col-\* classes. Always test inverted logic thoroughly - reversed thresholds and icon meanings (arrow-up becomes negative when lower is better).

---

### [012] Yearly Dashboard Index Page Enhancement with Preview Cards (2025-10-31) ✅ COMPLETE

**Challenge**: Yearly dashboard index page (resources/views/dashboard/yearly/index.blade.php) had minimal functionality - just a basic year selection dropdown with no preview information, quick navigation, or data visualization. User requested to add REGULER, CAPEX, GRPO, and NPI preview cards similar to monthly dashboard, displayed in full width with specific ordering.

**Solution**: Enhanced DashboardYearlyController with three new methods: getMultiYearChartData() fetches 5-year historical trends, getCurrentYearStats() calculates current year statistics, and getCurrentYearPreviewData() fetches detailed current year data from YearlyIndexController. Created four preview card blade files in resources/views/dashboard/yearly/preview/ (reguler.blade.php, grpo.blade.php, npi.blade.php, capex.blade.php) using same beautiful designs from monthly dashboard with progress bars, color-coded status badges, gradient headers, and tooltips. Completely redesigned yearly/index.blade.php with full-width cards (col-12) stacked vertically in requested order: REGULER, GRPO, NPI, CAPEX. Added year selection card, information card, quick links navigation, and multi-year performance chart using Chart.js.

**Key Learning**: Dashboard index pages should provide comprehensive preview and navigation capabilities. Consistency in UX across similar pages (monthly vs yearly) improves user familiarity. Reusing monthly dashboard card designs for yearly preview ensures visual consistency while adapting data structure (reguler_monthly vs reguler_yearly arrays). Full-width cards (col-12) provide better visibility for detailed tables with multiple columns compared to side-by-side layout (col-lg-6). Progress bars and status badges provide instant visual feedback on performance metrics. Testing with browser automation validates full workflow including data loading and card rendering. Initial loading timeout can occur when calling YearlyIndexController::index() due to heavy database queries across multiple projects, but successfully loads on retry.

---

### [013] Migration from CDN to Local Assets for Dashboard Libraries (2025-10-31) ✅ COMPLETE

**Challenge**: Dashboard pages were using external CDN links for Chart.js and ApexCharts libraries, which creates dependency on external services and potential performance/availability issues.

**Solution**: Migrated all dashboard visualizations to use local assets from public/adminlte/plugins. Updated Chart.js references in 3 files (resources/views/dashboard/monthly/index.blade.php, resources/views/dashboard/monthly/new_display.blade.php, resources/views/dashboard/yearly/index.blade.php) to use {{ asset('adminlte/plugins/chart.js/Chart.min.js') }} instead of CDN. Downloaded ApexCharts v3.45.1 (apexcharts.min.js and apexcharts.css) to public/adminlte/plugins/apexcharts/ directory. Updated ApexCharts references in 2 files (resources/views/dashboard/monthly/new_display.blade.php, resources/views/dashboard/yearly/new_display.blade.php) to use local assets.

**Key Learning**: AdminLTE already includes Chart.js in plugins/chart.js/ folder with multiple versions (Chart.js, Chart.min.js, Chart.bundle.js, Chart.bundle.min.js). When migrating from CDN to local assets, verify compatibility by checking library versions. Use Laravel's asset() helper for proper URL generation that respects public_path configuration. For libraries not included in AdminLTE (like ApexCharts), download specific versions to maintain consistency. PowerShell's Invoke-WebRequest is effective for downloading library files. Organize third-party libraries in public/adminlte/plugins/[library-name]/ for consistency with AdminLTE structure. After migration, test all charts to ensure functionality remains intact.

---

### [015] Scheduled POWITHETA truncate + SAP sync — deferred (2025-03-23) ⚠️ DEFERRED

**Challenge**: Automate twice-daily truncate-then-sync for PO With ETA to match manual UI behavior.

**Solution**: Not implemented yet. Full step-by-step plan (Artisan command, `Kernel` schedule, cron/Task Scheduler, `withoutOverlapping`) is saved in [docs/planned-powitheta-scheduled-sync.md](docs/planned-powitheta-scheduled-sync.md) and listed under Deferred in [docs/backlog.md](docs/backlog.md).

**Key Learning**: Defer until SAP SQL Server is reachable for development and production validation; `VerifySapSyncCommand` truncates only `Powitheta` — production automation must use the controller’s full three-table truncate (`PurchaseOrderItem`, `PurchaseOrder`, `Powitheta`).

---

### [019] POWITHETA scheduled sync UX: ticker, admin date range, history table (2026-03-25) ✅ COMPLETE

**Challenge**: Surface in-progress automatic sync to all users; let superadmin choose scheduled SAP date mode/range; persist sync run outcomes.

**Solution**: `powitheta_sync_histories` table + `PowithetaSyncHistory` model; `sync_from_sap` writes manual rows, artisan passes `sync_history_id` for scheduled/cli. `PowithetaRefreshFromSapCommand` uses `--scheduled`, sets `Cache::powitheta_scheduled_sync_in_progress`, merges `PowithetaScheduleSettings::getScheduledSapDatePayload()` (current year vs custom). Public `GET /api/powitheta-sync-status` + fixed ticker partial above coal ticker (also on login). Admin page: date mode + history table.

**Key Learning**: Manual PO With ETA modal remains the only driver for interactive sync dates; scheduled runs ignore modal and use JSON settings.

---

### [018] POWITHETA SAP sync current year + upsert source clarification (2026-03-25) ✅ COMPLETE

**Challenge**: Confine SAP pulls to the current calendar year; document that normalized POs are driven only by `powithetas`.

**Solution**: `SapService::resolvePowithetaSapDateRange()` clamps requested dates to [Jan 1 … Dec 31] of this year and caps end at today; `executePowithetaSqlQuery()` uses it. `sync_from_sap` success message and JSON include `sap_date_range`. UI modal and admin schedule help text updated. `VerifySapSyncCommand` powitheta defaults use `startOfYear`. Docs: [docs/planned-powitheta-po-upsert.md](docs/planned-powitheta-po-upsert.md).

**Key Learning**: Upsert path (`performConvertToPo`) already reads only `powithetas`; SAP feeds staging first, then conversion runs.

---

### [017] POWITHETA scheduled sync UI + staging-only truncate (2025-03-23) ✅ COMPLETE

**Challenge**: Configure automated SAP sync times from the app; align manual truncate with staging-only behavior.

**Solution**: Superadmin **Admin → POWITHETA sync schedule** (`PowithetaScheduleController`, `resources/views/admin/powitheta-schedule.blade.php`) saves `enabled` + two daily times to `storage/app/powitheta_schedule.json` via `PowithetaScheduleSettings`. `app/Console/Kernel.php` schedules `powitheta:refresh-from-sap` at those times. Command `PowithetaRefreshFromSapCommand` truncates `powithetas` only then calls `sync_from_sap`. `PowithetaController::truncate()` now clears **powithetas** only; PO index button label/confirm text updated.

**Key Learning**: OS must still run `php artisan schedule:run` every minute. Upsert refactor ([016]) is implemented — scheduled command uses same conversion as manual UI.

---

### [016] POWITHETA PO upsert (header patch + one-time lines) (2026-03-25) ✅ COMPLETE

**Challenge**: Avoid duplicate normalized POs on re-sync; for existing `doc_num` only refresh delivery/status fields from staging, not lines.

**Solution**: `performConvertToPo()` resolves each `po_no` from `powithetas`; if `PurchaseOrder` exists for `doc_num`, updates only `po_delivery_date`, `po_status`, `po_delivery_status` (first staging row per `po_no` by `id`); otherwise creates header + lines. Migration deduplicates legacy duplicate `doc_num` rows (keeps lowest `id`, deletes duplicate headers and their items) then adds unique index `purchase_orders_doc_num_unique`. See [docs/planned-powitheta-po-upsert.md](docs/planned-powitheta-po-upsert.md).

**Key Learning**: MySQL `SELECT DISTINCT po_no` with many columns is ambiguous; use distinct `po_no` pluck then `orderBy('id')->first()` per group for stable header fields.

---

### [014] PO Sent Details Grouped Display with Expandable Line Items (2025-12-03) ✅ COMPLETE

**Challenge**: PO Sent Details page displayed 198 individual line items in a flat table, making it difficult to understand PO-level summaries and requiring excessive scrolling to analyze data. Users needed a grouped view where each PO Number shows aggregated information with the ability to drill down into line items.

**Solution**: Refactored POController::po_sent_details() to group data by PO Number using Laravel collection's groupBy() method. Each grouped PO shows: item count, total amount (sum of line items), and shared attributes (vendor, dates, unit, status). Implemented DataTables child rows with HTML-encoded JSON data decoded via jQuery's html().text() method to handle server-side encoding. Created formatItemsTable() JavaScript function generating styled nested tables with subtotals. Added expand/collapse functionality with Font Awesome icons (fa-plus-circle/fa-minus-circle) toggling on click. Enhanced styling with light gray backgrounds for child rows, hover effects on icons, and professional table formatting with code-styled item codes.

**Key Learning**: When grouping server-side data for DataTables, use Laravel collections' groupBy() and map() methods to aggregate before returning JSON. DataTables renders child rows via row.child() method accepting HTML strings. Server-side JSON encoding in Blade with json_encode() produces HTML-entity-encoded strings (&quot; instead of ") - decode using jQuery's $('<textarea/>').html(data).text() before JSON.parse(). Store aggregated data separately from detail data to enable both summary display and drill-down capability. Child row tables benefit from nested styling (bg-light parent div, bg-white table) to visually distinguish from main table. Always include subtotals in child rows to verify data integrity between grouped totals and line item sums. Testing revealed 198 line items condensed to 59 PO Numbers (3.4:1 ratio), significantly improving data comprehension and reducing initial page load complexity.