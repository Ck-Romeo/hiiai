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
     * @return array<int, array{label: string, items: array<int, array{key: string, label: string, icon: string, badge?: int, tone?: string}>}>
     */
    public function menuGroups(): array
    {
        return [
            [
                'label' => 'Menus',
                'items' => [
                    ['key' => 'Command Overview', 'label' => 'Command Overview', 'icon' => 'layout-dashboard'],
                    ['key' => 'AI Research', 'label' => 'AI Research', 'icon' => 'bar-chart-3'],
                    ['key' => 'Work Place', 'label' => 'Work Place', 'icon' => 'bar-chart-3'],
                   
                ],
            ],
            [
                'label' => 'Intelligence',
                'items' => [
                    ['key' => 'Active Personnel', 'label' => 'Active Personnel', 'icon' => 'bar-chart-3'],
                    ['key' => 'Inactive Personnel', 'label' => 'Inactive Personnel', 'icon' => 'truck', 'badge' => 12, 'tone' => 'army'],
                    ['key' => 'Total Strength ', 'label' => 'Total Strength ', 'icon' => 'alert-triangle', 'badge' => 3, 'tone' => 'crimson'],
                    ['key' => 'Ranks', 'label' => 'Ranks', 'icon' => 'pie-chart'],
                    ['key' => 'Units', 'label' => 'Units', 'icon' => 'users'],
                    ['key' => 'Core', 'label' => 'Core', 'icon' => 'users'],
                    ['key' => 'Divs', 'label' => 'Divs', 'icon' => 'users'],
                    ['key' => 'Course', 'label' => 'Course', 'icon' => 'users'],
                    ['key' => 'Geo-Recon Telemetry', 'label' => 'Geo-Recon Telemetry', 'icon' => 'radar'],
                    ['key' => 'Budget & Expenditure', 'label' => 'Budget & Expenditure', 'icon' => 'wallet'],
                    ['key' => 'Compliance Ledger', 'label' => 'Compliance Ledger', 'icon' => 'file-check-2'],
                    ['key' => 'Supply Chain Nodes', 'label' => 'Supply Chain Nodes', 'icon' => 'network'],
                    ['key' => 'Encrypted Comms', 'label' => 'Encrypted Comms', 'icon' => 'radio'],
                    ['key' => 'System Diagnostics', 'label' => 'System Diagnostics', 'icon' => 'cpu'],
                ],
            ],
        ];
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
