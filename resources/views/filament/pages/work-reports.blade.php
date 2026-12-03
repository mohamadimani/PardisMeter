{{-- Styles: public/css/work-manager.css (wm-* classes). --}}
@php
    use App\Support\LocalizedDate;
    $toman = fn ($v) => number_format($v);
    $presets = ['this_month' => 'این ماه', 'last_month' => 'ماه قبل', 'three_months' => 'سه ماه اخیر', 'this_year' => 'امسال'];
@endphp

<x-filament-panels::page>
    <div class="wm-page">

        {{-- Range --}}
        <section class="wm-card">
            <div class="wm-card-body wm-pad">
                <form wire:submit="applyFilters" class="wm-filter">
                    <label>از تاریخ
                        @include('filament.partials.jalali-input', ['statePath' => 'from', 'key' => $rangeVersion])
                    </label>
                    <label>تا تاریخ
                        @include('filament.partials.jalali-input', ['statePath' => 'to', 'key' => $rangeVersion])
                    </label>
                    <button type="submit" class="wm-btn wm-btn-primary"><x-heroicon-o-funnel /> نمایش گزارش</button>
                    <div class="wm-actions" style="margin-inline-start:auto">
                        @foreach ($presets as $key => $label)
                            <button type="button" wire:click="setPreset('{{ $key }}')" class="wm-chip {{ $preset === $key ? 'is-on' : '' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </form>
                @error('from') <p class="wm-money-neg" style="margin:.5rem 0 0;font-size:.8rem">{{ $message }}</p> @enderror
                @error('to') <p class="wm-money-neg" style="margin:.5rem 0 0;font-size:.8rem">{{ $message }}</p> @enderror
            </div>
        </section>

        <div class="wm-stats">
            <div class="wm-stat wm-tone-success"><span class="wm-stat-icon"><x-heroicon-o-arrow-down-left /></span><span><div class="wm-stat-label">دریافتی ({{ $rangeLabel }})</div><div class="wm-stat-value">{{ $toman($income) }}<small>تومان</small></div></span></div>
            <div class="wm-stat wm-tone-danger"><span class="wm-stat-icon"><x-heroicon-o-arrow-up-right /></span><span><div class="wm-stat-label">هزینه</div><div class="wm-stat-value">{{ $toman($expenses) }}<small>تومان</small></div></span></div>
            <div class="wm-stat {{ $net >= 0 ? 'wm-tone-success' : 'wm-tone-danger' }}"><span class="wm-stat-icon"><x-heroicon-o-scale /></span><span><div class="wm-stat-label">سود خالص</div><div class="wm-stat-value {{ $net >= 0 ? 'wm-money-pos' : 'wm-money-neg' }}">{{ $toman($net) }}<small>تومان</small></div></span></div>
            <div class="wm-stat wm-tone-warning"><span class="wm-stat-icon"><x-heroicon-o-hand-raised /></span><span><div class="wm-stat-label">طلب از مشتری‌ها (تا امروز)</div><div class="wm-stat-value">{{ $toman($receivables['total']) }}<small>تومان</small></div><div class="wm-row-meta" style="margin-top:.2rem">مانده‌ی قراردادها {{ $toman($receivables['contracts']) }} · سایر {{ $toman($receivables['pending_outside_contracts']) }}</div></span></div>
            <div class="wm-stat wm-tone-gray"><span class="wm-stat-icon"><x-heroicon-o-receipt-percent /></span><span><div class="wm-stat-label">بدهی‌های پرداخت‌نشده</div><div class="wm-stat-value">{{ $toman($pendingExpenses) }}<small>تومان</small></div></span></div>
        </div>

        <div class="wm-grid-3">
            {{-- Six months --}}
            <section class="wm-card">
                <div class="wm-card-head">
                    <h3 class="wm-card-title"><x-heroicon-o-chart-bar /> روند شش ماه اخیر</h3>
                    <div class="wm-legend"><span><i style="background:rgb(var(--success-500))"></i>دریافتی</span><span><i style="background:rgb(var(--danger-400))"></i>هزینه</span></div>
                </div>
                <div class="wm-card-body wm-pad">
                    <div class="wm-bars">
                        @foreach ($months as $m)
                            <div class="wm-bar-group" title="{{ $m['label'] }} — دریافتی {{ $toman($m['income']) }}، هزینه {{ $toman($m['expenses']) }} تومان">
                                <div class="wm-bar-pair">
                                    <div class="wm-bar in" style="height: {{ round($m['income'] / $chartMax * 100, 1) }}%"></div>
                                    <div class="wm-bar out" style="height: {{ round($m['expenses'] / $chartMax * 100, 1) }}%"></div>
                                </div>
                                <div class="wm-bar-label">{{ explode(' ', $m['label'])[0] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Top clients --}}
            <section class="wm-card wm-tone-success">
                <div class="wm-card-head"><h3 class="wm-card-title"><x-heroicon-o-trophy /> بیشترین دریافتی</h3></div>
                <div class="wm-card-body">
                    @forelse ($topClients as $row)
                        <div class="wm-row">
                            <div class="wm-row-main"><div class="wm-row-title">{{ $row->client?->name ?? '—' }}</div></div>
                            <span class="wm-badge wm-tone-success">{{ $toman($row->total) }} تومان</span>
                        </div>
                    @empty
                        <div class="wm-empty"><x-heroicon-o-user-group /> در این بازه دریافتیِ مرتبط با مشتری ثبت نشده.</div>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Transactions --}}
        <section class="wm-card">
            <div class="wm-card-head">
                <h3 class="wm-card-title"><x-heroicon-o-list-bullet /> تراکنش‌های بازه <span class="wm-count">{{ $transactions->count() }}</span></h3>
                <div class="wm-actions">
                    <a href="{{ $newTransactionUrl }}" class="wm-btn"><x-heroicon-o-plus /> تراکنش جدید</a>
                    <a href="{{ $transactionUrl }}" class="wm-link" style="align-self:center">مدیریت تراکنش‌ها</a>
                </div>
            </div>
            <div class="wm-table-wrap">
                <table class="wm-table">
                    <thead><tr><th>تاریخ</th><th>عنوان</th><th>مشتری / پروژه</th><th>نوع</th><th>وضعیت</th><th style="text-align:end">مبلغ (تومان)</th></tr></thead>
                    <tbody>
                        @forelse ($transactions as $t)
                            <tr style="cursor:pointer" onclick="window.location='{{ $editUrl($t) }}'">
                                <td style="white-space:nowrap">{{ LocalizedDate::toJalali($t->transaction_date) }}</td>
                                <td style="font-weight:600">{{ $t->title }}</td>
                                <td>{{ $t->client?->name ?? $t->project?->title ?? '—' }}</td>
                                <td><span class="wm-badge {{ $t->type === 'income' ? 'wm-tone-success' : 'wm-tone-danger' }}">{{ $t->type === 'income' ? 'دریافتی' : 'هزینه' }}</span></td>
                                <td><span class="wm-badge {{ $t->status === 'paid' ? 'wm-tone-info' : 'wm-tone-warning' }}">{{ $t->status === 'paid' ? 'پرداخت‌شده' : 'در انتظار' }}</span></td>
                                <td style="text-align:end;font-weight:700" class="{{ $t->type === 'income' ? 'wm-money-pos' : 'wm-money-neg' }}">{{ $t->type === 'income' ? '+' : '−' }}{{ $toman($t->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="wm-empty"><x-heroicon-o-inbox /> در این بازه تراکنشی ثبت نشده.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
