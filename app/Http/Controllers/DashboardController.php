<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Quotation;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $now = now();
        $start = $now->copy()->subMonths(11)->startOfMonth();

        $recent = Invoice::with(['items', 'customer'])->where('invoice_date', '>=', $start)->get();

        $months = collect(range(11, 0))->map(fn ($i) => $now->copy()->subMonths($i)->startOfMonth());
        $sum = fn ($set) => $set->sum(fn ($i) => $i->total);

        $chart = [
            'labels' => $months->map(fn ($m) => $m->format('M y'))->all(),
            'invoiced' => $months->map(fn ($m) => $sum($recent->filter(
                fn ($i) => $i->status !== 'Draft' && $i->invoice_date->isSameMonth($m) && $i->invoice_date->isSameYear($m)
            )))->all(),
            'paid' => $months->map(fn ($m) => $sum($recent->filter(
                fn ($i) => $i->status === 'Paid' && $i->invoice_date->isSameMonth($m) && $i->invoice_date->isSameYear($m)
            )))->all(),
        ];

        $thisMonth = $recent->filter(fn ($i) => $i->invoice_date->isSameMonth($now) && $i->invoice_date->isSameYear($now));
        $outstanding = Invoice::with('items')->where('status', 'Emailed')->get();

        return Inertia::render('Dashboard', [
            'stats' => [
                'invoiced_this_month' => $sum($thisMonth->where('status', '!=', 'Draft')),
                'paid_this_month' => $sum($thisMonth->where('status', 'Paid')),
                'outstanding' => $sum($outstanding),
                'overdue_count' => $outstanding->filter(fn ($i) => $i->due_date->isPast())->count(),
                'active_customers' => Customer::where('is_active', true)->count(),
                'active_contracts' => Contract::where('status', 'Signed')->count(),
                'open_quotations' => Quotation::where('status', 'Emailed')->count(),
            ],
            'chart' => $chart,
            'expiring' => Contract::with('customer')->where('status', 'Signed')
                ->whereBetween('end_date', [$now->toDateString(), $now->copy()->addDays(60)->toDateString()])
                ->orderBy('end_date')->limit(6)->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'number' => $c->display_number,
                    'customer' => $c->customer->company ?: $c->customer->name,
                    'end_date' => $c->end_date->format('Y-m-d'),
                ]),
            'recent_invoices' => Invoice::with(['items', 'customer'])->latest('invoice_date')->latest('number')->limit(7)->get()
                ->map(fn ($i) => [
                    'id' => $i->id,
                    'number' => $i->display_number,
                    'customer' => $i->customer->company ?: $i->customer->name,
                    'date' => $i->invoice_date->format('Y-m-d'),
                    'status' => $i->status,
                    'total' => $i->total,
                ]),
        ]);
    }
}
