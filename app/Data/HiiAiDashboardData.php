<?php

namespace App\Data;

/**
 * Single data source for the DADP dashboard.
 *
 * Every method below returns plain arrays so the Livewire view can render
 * without any JS chart library. Replace the sample arrays with Eloquent
 * queries, cached aggregates, or service calls where marked with TODO.
 */
readonly class HiiAiDashboardData
{
    /**
     * Left sidebar navigation groups.
     *
     * TODO: Load from a permissions/menu table so each role sees its own items.
     *
     * @return array<int, array{label: string, items: array<int, array{key: string, label: string, slug: string, icon: string, badge?: int, tone?: string}>}>
     */
    public function menuGroups(): array
    {
        return [
            [
                'label' => 'Menus',
                'items' => [
                    ['key' => 'Command Overview', 'label' => 'Command Overview', 'slug' => 'command-overview', 'icon' => 'layout-dashboard'],
                    ['key' => 'AI Research', 'label' => 'AI Research', 'slug' => 'ai-research', 'icon' => 'bar-chart-3'],
                    ['key' => 'Work Place', 'label' => 'Work Place', 'slug' => 'work-place', 'icon' => 'bar-chart-3'],
                ],
            ],
            [
                'label' => 'Intelligence',
                'items' => [
                    ['key' => 'Active Personnel', 'label' => 'Active Personnel', 'slug' => 'active-personnel', 'icon' => 'bar-chart-3'],
                    ['key' => 'Inactive Personnel', 'label' => 'Inactive Personnel', 'slug' => 'inactive-personnel', 'icon' => 'truck', 'badge' => 12, 'tone' => 'army'],
                    ['key' => 'Total Strength', 'label' => 'Total Strength', 'slug' => 'total-strength', 'icon' => 'alert-triangle', 'badge' => 3, 'tone' => 'crimson'],
                    ['key' => 'Ranks', 'label' => 'Ranks', 'slug' => 'ranks', 'icon' => 'pie-chart'],
                    ['key' => 'Units', 'label' => 'Units', 'slug' => 'units', 'icon' => 'users'],
                    ['key' => 'Core', 'label' => 'Core', 'slug' => 'core', 'icon' => 'users'],
                    ['key' => 'Divs', 'label' => 'Divs', 'slug' => 'divs', 'icon' => 'users'],
                    ['key' => 'Course', 'label' => 'Course', 'slug' => 'course', 'icon' => 'users'],
                    ['key' => 'Geo-Recon Telemetry', 'label' => 'Geo-Recon Telemetry', 'slug' => 'geo-recon-telemetry', 'icon' => 'radar'],
                    ['key' => 'Budget & Expenditure', 'label' => 'Budget & Expenditure', 'slug' => 'budget-expenditure', 'icon' => 'wallet'],
                    ['key' => 'Compliance Ledger', 'label' => 'Compliance Ledger', 'slug' => 'compliance-ledger', 'icon' => 'file-check-2'],
                    ['key' => 'Supply Chain Nodes', 'label' => 'Supply Chain Nodes', 'slug' => 'supply-chain-nodes', 'icon' => 'network'],
                    ['key' => 'Encrypted Comms', 'label' => 'Encrypted Comms', 'slug' => 'encrypted-comms', 'icon' => 'radio'],
                    ['key' => 'System Diagnostics', 'label' => 'System Diagnostics', 'slug' => 'system-diagnostics', 'icon' => 'cpu'],
                ],
            ],
        ];
    }

    /**
     * Menu key => URL slug map used to register a dedicated Livewire page per menu.
     *
     * @return array<string, string>
     */
    public function menuSlugs(): array
    {
        return collect($this->menuGroups())
            ->flatMap(fn (array $group): array => collect($group['items'])
                ->mapWithKeys(fn (array $item): array => [$item['key'] => $item['slug']])
                ->all())
            ->all();
    }

    /**
     * Resolve the named Livewire route for a sidebar menu key.
     */
    public function routeForMenu(string $key): string
    {
        if ($key === 'AI Research') {
            return 'ai-research';
        }
        if($key==='Command Overview'){
            $slug='';
            $key='dashboard';
        }else{
            $slug='menu.';
        }

        return $slug.($this->menuSlugs()[$key] ?? 'dashboard');
    }

    /**
     * Navbar command alerts.
     *
     * TODO: Query Notification::where('read_at', null)->latest()->limit(20)->get()
     *       and map each database notification into this shape.
     *
     * @return array<int, array{id: int, title: string, desc: string, time: string, type: string}>
     */
    public function notifications(): array
    {
        return [
            ['id' => 1, 'title' => 'Critical Perimeter Anomaly', 'desc' => 'Sector 4 firewall triggered high-priority block.', 'time' => '2m ago', 'type' => 'critical'],
            ['id' => 2, 'title' => 'Supply Convoy Arrived', 'desc' => '1st DADP Armored received Q4 fuel reserves.', 'time' => '24m ago', 'type' => 'success'],
            ['id' => 3, 'title' => 'Expenditure Threshold Alert', 'desc' => 'Defense R&D reached 82% of monthly allocation.', 'time' => '1h ago', 'type' => 'critical'],
            ['id' => 4, 'title' => 'Telemetry Sync Complete', 'desc' => 'All 148 field units reporting nominal status.', 'time' => '3h ago', 'type' => 'success'],
        ];
    }

    /**
     * Top KPI cards.
     *
     * TODO: Replace with cached aggregate queries for the selected period/team.
     *
     * @return array<int, array{label: string, value: string, delta: string, note: string, tone: string, icon: string}>
     */
    public function kpis(): array
    {
        return [
            ['label' => 'Active Personnel', 'value' => '849,400', 'delta' => '+2.2%', 'note' => 'Vs. 495,100 prior Years', 'tone' => 'army', 'icon' => 'trending-up'],
            ['label' => 'Inactive', 'value' => '12,850', 'delta' => '+3.8%', 'note' => ' 5% containment threshold', 'tone' => 'crimson', 'icon' => 'flame'],
            ['label' => 'Missing', 'value' => '5 / 152', 'delta' => '0.3%', 'note' => 'in active service', 'tone' => 'army', 'icon' => 'shield'],
            ['label' => 'Sick', 'value' => '07', 'delta' => '2 Critical', 'note' => 'Avg. normal ailment ', 'tone' => 'crimson', 'icon' => 'siren'],
        ];
    }

    /**
     * Grouped bar chart: monthly revenue vs expenditure vs reserve ($k).
     *
     * TODO: Query monthly sums from transactions/ledger entries grouped by month.
     *
     * @return array{labels: array<int, string>, series: array<int, array{label: string, color: string, values: array<int, int>}>}
     */
    public function barChart(): array
    {
        return [
            'labels' => ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            'series' => [
                ['label' => 'Revenue', 'color' => '#556B2F', 'values' => [390, 430, 415, 480, 510, 624]],
                ['label' => 'Expenditure', 'color' => '#8B1E24', 'values' => [140, 155, 130, 165, 148, 172]],
                ['label' => 'Reserve', 'color' => '#94a3b8', 'values' => [95, 110, 105, 120, 135, 150]],
            ],
        ];
    }

    /**
     * Doughnut chart: division budget allocation percentages.
     *
     * TODO: Aggregate allocations by division and compute percentages in SQL/PHP.
     *
     * @return array<int, array{label: string, percent: int, color: string}>
     */
    public function allocation(): array
    {
        return [
            ['label' => 'Field Ops', 'percent' => 38, 'color' => '#556B2F'],
            ['label' => 'Defense R&D', 'percent' => 26, 'color' => '#8B1E24'],
            ['label' => 'Logistics', 'percent' => 18, 'color' => '#8ea16e'],
            ['label' => 'Cyber Intel', 'percent' => 12, 'color' => '#d64d55'],
            ['label' => 'Tactical Reserve', 'percent' => 6, 'color' => '#475569'],
        ];
    }

    /**
     * Line/area telemetry chart for the selected timeframe (7D / 30D).
     *
     * TODO: Read time-bucketed readiness and risk averages from telemetry logs.
     *
     * @return array{labels: array<int, string>, readiness: array<int, float>, risk: array<int, int>}
     */
    public function telemetry(string $timeframe): array
    {
        if ($timeframe === '30D') {
            return [
                'labels' => ['Wk 1', 'Wk 2', 'Wk 3', 'Wk 4'],
                'readiness' => [89.5, 92.8, 95.4, 98.4],
                'risk' => [32, 25, 19, 12],
            ];
        }

        return [
            'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            'readiness' => [92, 94, 93, 96, 97, 96.5, 98.4],
            'risk' => [24, 29, 21, 18, 26, 15, 12],
        ];
    }

    /**
     * Table View I: detailed operational / transaction ledger.
     *
     * TODO: Replace with a paginated Eloquent query using search/status filters.
     *
     * @return array<int, array{id: string, sector: string, lead: string, type: string, amount: string, status: string}>
     */
    public function operations(): array
    {
        return [
            ['id' => 'OP-8841', 'sector' => 'Northern Ridge', 'lead' => 'Capt. R. Sterling', 'type' => 'Reconnaissance', 'amount' => '$420,000', 'status' => 'Active'],
            ['id' => 'OP-8842', 'sector' => 'Redwood Cyber Hub', 'lead' => 'Lt. E. Vance', 'type' => 'Threat Containment', 'amount' => '$315,500', 'status' => 'Critical'],
            ['id' => 'OP-8843', 'sector' => 'Harbor Logistics', 'lead' => 'Maj. D. Okafor', 'type' => 'Supply Chain', 'amount' => '$680,000', 'status' => 'Completed'],
            ['id' => 'OP-8844', 'sector' => 'Eastern Outpost', 'lead' => 'Capt. S. Lindqvist', 'type' => 'Infrastructure', 'amount' => '$290,200', 'status' => 'Active'],
            ['id' => 'OP-8845', 'sector' => 'Sector 9 Relay', 'lead' => 'Lt. K. Takahashi', 'type' => 'Signal Security', 'amount' => '$195,800', 'status' => 'Critical'],
            ['id' => 'OP-8846', 'sector' => 'Central Command', 'lead' => 'Col. H. Mercer', 'type' => 'Audit & Compliance', 'amount' => '$510,000', 'status' => 'Completed'],
        ];
    }

    /**
     * Table View II: compact unit readiness matrix with progress telemetry.
     *
     * TODO: Query unit readiness snapshots keyed by current team.
     *
     * @return array<int, array{name: string, color: string, personnel: int, supply: int, risk: string, riskTone: string, efficiency: string}>
     */
    public function readinessMatrix(): array
    {
        return [
            ['name' => '1st DADP Armored', 'color' => '#556B2F', 'personnel' => 420, 'supply' => 94, 'risk' => 'Low (0.12)', 'riskTone' => 'army', 'efficiency' => '98.2 / 100'],
            ['name' => 'Redwood Cyber Defense', 'color' => '#8B1E24', 'personnel' => 185, 'supply' => 76, 'risk' => 'Elevated (0.68)', 'riskTone' => 'crimson', 'efficiency' => '84.5 / 100'],
            ['name' => '7th Recon & Aerial', 'color' => '#6f844e', 'personnel' => 310, 'supply' => 89, 'risk' => 'Moderate (0.31)', 'riskTone' => 'slate', 'efficiency' => '91.8 / 100'],
            ['name' => 'Southern Supply Corps', 'color' => '#991B1B', 'personnel' => 540, 'supply' => 97, 'risk' => 'Low (0.09)', 'riskTone' => 'army', 'efficiency' => '96.4 / 100'],
        ];
    }

    /**
     * Tabular middle-column content for each sidebar menu page.
     *
     * TODO: Replace each sample dataset with a paginated Eloquent query scoped
     *       to the current team and the authenticated user's clearance.
     *
     * @return array{title: string, description: string, columns: array<int, string>, rows: array<int, array{cells: array<int, string>, status: string, tone: string}>}
     */
    public function menuTable(string $key): array
    {
        $tables = [
            'Command Overview' => [
                'title' => 'Active Deployment & Transaction Ledger',
                'description' => 'Command-wide operational directives with allocation and priority flags',
                'columns' => ['Operation ID', 'Sector / Lead', 'Classification', 'Allocation'],
                'rows' => array_map(
                    fn (array $row): array => [
                        'cells' => [$row['id'], $row['sector'].' · '.$row['lead'], $row['type'], $row['amount']],
                        'status' => $row['status'],
                        'tone' => match ($row['status']) {
                            'Active' => 'army',
                            'Critical' => 'crimson',
                            default => 'slate',
                        },
                    ],
                    $this->operations(),
                ),
            ],
            'Work Place' => [
                'title' => 'Workplace Task Register',
                'description' => 'Assigned directives, desk ownership and submission deadlines',
                'columns' => ['Task Ref', 'Unit / Desk', 'Owner', 'Due Date'],
                'rows' => [
                    ['cells' => ['WP-2041', 'Operations Desk', 'Maj. D. Okafor', '31 Dec 2026'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['WP-2042', 'Personnel Records', 'Capt. R. Sterling', '02 Jan 2027'], 'status' => 'Pending', 'tone' => 'slate'],
                    ['cells' => ['WP-2043', 'Policy Review Cell', 'Col. H. Mercer', '29 Dec 2026'], 'status' => 'Critical', 'tone' => 'crimson'],
                    ['cells' => ['WP-2044', 'Logistics Coordination', 'Lt. K. Takahashi', '05 Jan 2027'], 'status' => 'Active', 'tone' => 'army'],
                ],
            ],
            'Active Personnel' => [
                'title' => 'Active Personnel Roster',
                'description' => 'Verified serving personnel by formation, appointment and clearance',
                'columns' => ['Service No.', 'Name', 'Formation', 'Appointment'],
                'rows' => [
                    ['cells' => ['NA-88412', 'Maj. D. Okafor', '1st DADP Armored', 'Battalion Commander'], 'status' => 'Deployed', 'tone' => 'army'],
                    ['cells' => ['NA-77109', 'Capt. R. Sterling', '7th Recon & Aerial', 'Reconnaissance Lead'], 'status' => 'Deployed', 'tone' => 'army'],
                    ['cells' => ['NA-65120', 'Lt. E. Vance', 'Redwood Cyber Defense', 'Threat Analyst'], 'status' => 'On Alert', 'tone' => 'crimson'],
                    ['cells' => ['NA-90244', 'Capt. S. Lindqvist', 'Southern Supply Corps', 'Logistics Officer'], 'status' => 'Deployed', 'tone' => 'army'],
                ],
            ],
            'Inactive Personnel' => [
                'title' => 'Inactive Personnel Register',
                'description' => 'Reserve, redeployment and administrative hold records',
                'columns' => ['Service No.', 'Name', 'Last Formation', 'Reason'],
                'rows' => [
                    ['cells' => ['NA-54018', 'Lt. A. Bello', 'Central Command', 'Leave'], 'status' => 'Inactive', 'tone' => 'slate'],
                    ['cells' => ['NA-49822', 'Sgt. M. Ibrahim', 'Harbor Logistics', 'Medical Hold'], 'status' => 'Review', 'tone' => 'crimson'],
                    ['cells' => ['NA-61204', 'Cpl. J. Musa', 'Sector 9 Relay', 'Reserve Pool'], 'status' => 'Inactive', 'tone' => 'slate'],
                    ['cells' => ['NA-73015', 'Lt. C. Adaeze', '7th Recon & Aerial', 'Retraining'], 'status' => 'Pending', 'tone' => 'army'],
                ],
            ],
            'Total Strength' => [
                'title' => 'Consolidated Strength Summary',
                'description' => 'Authorised establishment versus verified active strength by formation',
                'columns' => ['Formation', 'Authorised', 'Verified', 'Variance'],
                'rows' => [
                    ['cells' => ['1st DADP Armored', '450', '420', '-30'], 'status' => 'Critical', 'tone' => 'crimson'],
                    ['cells' => ['Redwood Cyber Defense', '200', '185', '-15'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['7th Recon & Aerial', '320', '310', '-10'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['Southern Supply Corps', '550', '540', '-10'], 'status' => 'Active', 'tone' => 'army'],
                ],
            ],
            'Ranks' => [
                'title' => 'Rank Establishment Matrix',
                'description' => 'Authorised rank bands, incumbents and promotion board status',
                'columns' => ['Rank Band', 'Grade', 'Incumbents', 'Board Cycle'],
                'rows' => [
                    ['cells' => ['Field Marshal', 'OF-10', '1', 'Q4 2026'], 'status' => 'Verified', 'tone' => 'army'],
                    ['cells' => ['Lieutenant General', 'OF-8', '6', 'Q4 2026'], 'status' => 'Verified', 'tone' => 'army'],
                    ['cells' => ['Colonel', 'OF-5', '24', 'Q1 2027'], 'status' => 'Review', 'tone' => 'crimson'],
                    ['cells' => ['Captain', 'OF-2', '182', 'Q1 2027'], 'status' => 'Active', 'tone' => 'army'],
                ],
            ],
            'Units' => [
                'title' => 'Unit Registry',
                'description' => 'Operational units, parent formations and current readiness',
                'columns' => ['Unit Code', 'Unit Name', 'Parent Formation', 'Commanding Officer'],
                'rows' => [
                    ['cells' => ['U-101', '1st DADP Armored', 'Northern Command', 'Col. H. Mercer'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['U-204', 'Redwood Cyber Defense', 'Cyber Directorate', 'Lt. E. Vance'], 'status' => 'Critical', 'tone' => 'crimson'],
                    ['cells' => ['U-307', '7th Recon & Aerial', 'Eastern Command', 'Capt. R. Sterling'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['U-412', 'Southern Supply Corps', 'Logistics Command', 'Capt. S. Lindqvist'], 'status' => 'Active', 'tone' => 'army'],
                ],
            ],
            'Core' => [
                'title' => 'Core Directorates',
                'description' => 'Institutional core functions and directorate accountability',
                'columns' => ['Directorate', 'Mandate', 'Lead', 'Reporting Cycle'],
                'rows' => [
                    ['cells' => ['Operations', 'Field coordination', 'Col. H. Mercer', 'Daily'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['Intelligence', 'Threat assessment', 'Lt. E. Vance', 'Daily'], 'status' => 'Critical', 'tone' => 'crimson'],
                    ['cells' => ['Logistics', 'Supply and maintenance', 'Capt. S. Lindqvist', 'Weekly'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['Administration', 'Personnel and records', 'Maj. D. Okafor', 'Weekly'], 'status' => 'Active', 'tone' => 'army'],
                ],
            ],
            'Divs' => [
                'title' => 'Divisional Readiness Matrix',
                'description' => 'Comparative divisional supply integrity and efficiency telemetry',
                'columns' => ['Division', 'Personnel', 'Supply Integrity', 'Efficiency'],
                'rows' => array_map(
                    fn (array $row): array => [
                        'cells' => [$row['name'], (string) $row['personnel'], $row['supply'].'%', $row['efficiency']],
                        'status' => $row['riskTone'] === 'crimson' ? 'Elevated' : 'Nominal',
                        'tone' => $row['riskTone'] === 'crimson' ? 'crimson' : 'army',
                    ],
                    $this->readinessMatrix(),
                ),
            ],
            'Course' => [
                'title' => 'Training Course Schedule',
                'description' => 'Accredited institutional courses, cohorts and completion status',
                'columns' => ['Course Code', 'Curriculum', 'Cohort', 'Instructor'],
                'rows' => [
                    ['cells' => ['TR-401', 'Command Staff Studies', 'Q4 Cohort A', 'Col. H. Mercer'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['TR-418', 'Cyber Threat Containment', 'Q4 Cohort B', 'Lt. E. Vance'], 'status' => 'Critical', 'tone' => 'crimson'],
                    ['cells' => ['TR-522', 'Field Logistics Planning', 'Q1 Cohort A', 'Capt. S. Lindqvist'], 'status' => 'Scheduled', 'tone' => 'slate'],
                    ['cells' => ['TR-610', 'Reconnaissance Doctrine', 'Q1 Cohort B', 'Capt. R. Sterling'], 'status' => 'Scheduled', 'tone' => 'slate'],
                ],
            ],
            'Geo-Recon Telemetry' => [
                'title' => 'Geo-Reconnaissance Telemetry Feed',
                'description' => 'Sector surveillance assets, last ping and signal integrity',
                'columns' => ['Sector', 'Asset', 'Coordinates', 'Signal'],
                'rows' => [
                    ['cells' => ['Northern Ridge', 'Recon Drone R-12', '09.0821 N, 07.4910 E', '98.2%'], 'status' => 'Nominal', 'tone' => 'army'],
                    ['cells' => ['Redwood Cyber Hub', 'Perimeter Sensor R-04', '09.0580 N, 07.4905 E', '76.4%'], 'status' => 'Critical', 'tone' => 'crimson'],
                    ['cells' => ['Harbor Logistics', 'Maritime Relay R-09', '06.4542 N, 03.3911 E', '94.6%'], 'status' => 'Nominal', 'tone' => 'army'],
                    ['cells' => ['Sector 9 Relay', 'Signal Tower S-09', '10.2150 N, 08.5312 E', '81.0%'], 'status' => 'Review', 'tone' => 'crimson'],
                ],
            ],
            'Budget & Expenditure' => [
                'title' => 'Budget & Expenditure Ledger',
                'description' => 'Allocation release, committed spend and variance against ceiling',
                'columns' => ['Vote Code', 'Programme', 'Allocated', 'Committed'],
                'rows' => [
                    ['cells' => ['DEF-2026-01', 'Field Operations', '$1,420,000', '$1,180,400'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['DEF-2026-02', 'Defense R&D', '$960,000', '$787,200'], 'status' => 'Critical', 'tone' => 'crimson'],
                    ['cells' => ['DEF-2026-03', 'Logistics & Supply', '$740,000', '$612,850'], 'status' => 'Active', 'tone' => 'army'],
                    ['cells' => ['DEF-2026-04', 'Cyber Intelligence', '$520,000', '$398,000'], 'status' => 'Active', 'tone' => 'army'],
                ],
            ],
            'Compliance Ledger' => [
                'title' => 'Compliance & Audit Ledger',
                'description' => 'Policy controls, evidence status and review outcomes',
                'columns' => ['Control ID', 'Policy Domain', 'Auditor', 'Last Reviewed'],
                'rows' => [
                    ['cells' => ['CMP-011', 'Information Classification', 'Col. H. Mercer', '28 Dec 2026'], 'status' => 'Compliant', 'tone' => 'army'],
                    ['cells' => ['CMP-019', 'Access Delegation', 'Lt. E. Vance', '24 Dec 2026'], 'status' => 'Critical', 'tone' => 'crimson'],
                    ['cells' => ['CMP-024', 'Procurement Approval', 'Capt. S. Lindqvist', '30 Dec 2026'], 'status' => 'Compliant', 'tone' => 'army'],
                    ['cells' => ['CMP-031', 'Records Retention', 'Maj. D. Okafor', '20 Dec 2026'], 'status' => 'Review', 'tone' => 'slate'],
                ],
            ],
            'Supply Chain Nodes' => [
                'title' => 'Supply Chain Node Status',
                'description' => 'Depots, forward bases and convoy clearance state',
                'columns' => ['Node ID', 'Depot / Hub', 'Stock Integrity', 'Last Dispatch'],
                'rows' => [
                    ['cells' => ['SC-104', 'Harbor Logistics Depot', '97%', '30 Dec 2026'], 'status' => 'Nominal', 'tone' => 'army'],
                    ['cells' => ['SC-208', 'Northern Ridge Forward Base', '89%', '29 Dec 2026'], 'status' => 'Nominal', 'tone' => 'army'],
                    ['cells' => ['SC-312', 'Eastern Outpost Store', '76%', '26 Dec 2026'], 'status' => 'Review', 'tone' => 'crimson'],
                    ['cells' => ['SC-419', 'Central Command Armoury', '94%', '31 Dec 2026'], 'status' => 'Nominal', 'tone' => 'army'],
                ],
            ],
            'Encrypted Comms' => [
                'title' => 'Encrypted Communications Channels',
                'description' => 'Secure voice and data links with cipher health and latency',
                'columns' => ['Channel', 'Link Type', 'Cipher Suite', 'Latency'],
                'rows' => [
                    ['cells' => ['CH-ALPHA', 'Command Voice', 'AES-256-GCM', '18ms'], 'status' => 'Secure', 'tone' => 'army'],
                    ['cells' => ['CH-BRAVO', 'Field Data Relay', 'ChaCha20-Poly1305', '42ms'], 'status' => 'Secure', 'tone' => 'army'],
                    ['cells' => ['CH-DELTA', 'Sector 9 Uplink', 'AES-256-GCM', '186ms'], 'status' => 'Degraded', 'tone' => 'crimson'],
                    ['cells' => ['CH-ECHO', 'Logistics Dispatch', 'ChaCha20-Poly1305', '31ms'], 'status' => 'Secure', 'tone' => 'army'],
                ],
            ],
            'System Diagnostics' => [
                'title' => 'System Diagnostics & Service Health',
                'description' => 'Infrastructure services, uptime and incident watch',
                'columns' => ['Service', 'Region', 'Uptime', 'Last Check'],
                'rows' => [
                    ['cells' => ['HiiAI Orchestrator', 'Private Cloud A', '99.98%', '31 Dec 2026 12:00'], 'status' => 'Healthy', 'tone' => 'army'],
                    ['cells' => ['Conversation Store', 'Private Cloud A', '99.95%', '31 Dec 2026 12:00'], 'status' => 'Healthy', 'tone' => 'army'],
                    ['cells' => ['Telemetry Ingest', 'Field Edge B', '97.40%', '31 Dec 2026 11:58'], 'status' => 'Warning', 'tone' => 'crimson'],
                    ['cells' => ['Document Vault', 'Private Cloud B', '99.99%', '31 Dec 2026 12:00'], 'status' => 'Healthy', 'tone' => 'army'],
                ],
            ],
        ];

        return $tables[$key] ?? $tables['Command Overview'];
    }

    /**
     * Quick directive suggestions in the right copilot panel.
     *
     * @return array<int, string>
     */
    public function quickPrompts(): array
    {
        return [
            'Summarize critical priority incidents',
            'Audit Q4 expenditure burn rate',
        ];
    }

    /**
     * Deterministic fallback used when the HiiAI provider is unavailable.
     *
     * TODO: Remove once HiiAI's provider is guaranteed to be reachable.
     */
    public function copilotReply(string $message, string $mode): string
    {
        $needle = strtolower($message);

        if (str_contains($needle, 'critical') || str_contains($needle, 'incident')) {
            return '2 Critical Incidents isolated: OP-8842 (Redwood Cyber Hub) and OP-8845 (Sector 9 Relay). Automated perimeter containment is active.';
        }

        if (str_contains($needle, 'burn') || str_contains($needle, 'expenditure')) {
            return 'Q4 Tactical Expenditure stands at $612,850 (+3.8% QoQ), remaining safely inside the 5.0% variance ceiling.';
        }

        return "Directive logged under {$mode}. Cross-referencing live telemetry: 1st DADP Armored is operating at 98.2% efficiency, while Redwood Cyber Hub has 2 active containment flags under review.";
    }
}
