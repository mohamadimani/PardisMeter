{{-- Styles: public/css/work-manager.css (wm-* classes). --}}
@php
    use App\Support\LocalizedDate;
    $priority = [
        'urgent' => ['فوری', 'wm-tone-danger'], 'high' => ['زیاد', 'wm-tone-warning'],
        'normal' => ['معمولی', 'wm-tone-info'], 'low' => ['کم', 'wm-tone-gray'],
    ];
    $projectStatus = ['planning' => 'در برنامه', 'active' => 'در حال انجام', 'on_hold' => 'متوقف'];
    $toman = fn ($v) => number_format($v);
    $time = fn ($d) => $d ? LocalizedDate::toJalaliDateTime($d, 'HH:mm') : null;
@endphp

<x-filament-panels::page>
    <div class="wm-page">

        <div class="wm-hero">
            <div>
                <h2>{{ $greeting }} 👋</h2>
                <p>امروز {{ $todayLabel }} · {{ $todayTasks->count() }} کار برای امروز، {{ $upcomingReminders->count() }} یادآوری در هفته‌ی پیش رو</p>
            </div>
            <div class="wm-actions">
                <a href="{{ \App\Filament\Pages\MorningReport::getUrl() }}" class="wm-btn"><x-heroicon-o-sun /> گزارش صبحگاهی</a>
                <a href="{{ $urls['newTask'] }}" class="wm-btn"><x-heroicon-o-plus /> وظیفه</a>
                <a href="{{ $urls['newReminder'] }}" class="wm-btn"><x-heroicon-o-bell /> یادآوری</a>
                <a href="{{ $urls['newClient'] }}" class="wm-btn"><x-heroicon-o-user-plus /> مشتری</a>
                <a href="{{ $urls['chat'] }}" class="wm-btn"><x-heroicon-o-sparkles /> دستیار</a>
            </div>
        </div>

        <div class="wm-stats">
            <a href="{{ $urls['tasks'] }}" class="wm-stat">
                <span class="wm-stat-icon"><x-heroicon-o-clipboard-document-check /></span>
                <span><div class="wm-stat-label">کارهای امروز</div><div class="wm-stat-value">{{ $todayTasks->count() }}</div></span>
            </a>
            <a href="{{ $urls['tasks'] }}" class="wm-stat {{ $overdueTasksCount ? 'wm-tone-danger' : 'wm-tone-gray' }}">
                <span class="wm-stat-icon"><x-heroicon-o-exclamation-triangle /></span>
                <span><div class="wm-stat-label">عقب‌افتاده</div><div class="wm-stat-value">{{ $overdueTasksCount }}</div></span>
            </a>
            <a href="{{ $urls['projects'] }}" class="wm-stat wm-tone-info">
                <span class="wm-stat-icon"><x-heroicon-o-briefcase /></span>
                <span><div class="wm-stat-label">پروژه‌های فعال</div><div class="wm-stat-value">{{ $activeProjectsCount }}</div></span>
            </a>
            <a href="{{ $urls['transactions'] }}" class="wm-stat wm-tone-warning">
                <span class="wm-stat-icon"><x-heroicon-o-banknotes /></span>
                <span><div class="wm-stat-label">مطالبات وصول‌نشده</div><div class="wm-stat-value">{{ $toman($pendingReceivables) }}<small>تومان</small></div></span>
            </a>
        </div>

        <div class="wm-grid-2">
            {{-- Today --}}
            <section class="wm-card">
                <div class="wm-card-head">
                    <h3 class="wm-card-title"><x-heroicon-o-sun /> کارهای امروز <span class="wm-count">{{ $todayTasks->count() }}</span></h3>
                    <a class="wm-link" href="{{ $urls['tasks'] }}">همه‌ی وظایف</a>
                </div>
                <div class="wm-card-body">
                    @forelse ($todayTasks as $task)
                        <a href="{{ $taskEdit($task) }}" class="wm-row">
                            <div class="wm-row-main">
                                <div class="wm-row-title">{{ $task->title }}</div>
                                <div class="wm-row-meta">
                                    @if ($time($task->due_at)) <span><x-heroicon-o-clock /> {{ $time($task->due_at) }}</span> @endif
                                    @if ($task->project?->title ?? $task->client?->name) <span><x-heroicon-o-folder /> {{ $task->project?->title ?? $task->client?->name }}</span> @endif
                                </div>
                            </div>
                            <span class="wm-badge {{ $priority[$task->priority][1] ?? '' }}">{{ $priority[$task->priority][0] ?? $task->priority }}</span>
                        </a>
                    @empty
                        <div class="wm-empty"><x-heroicon-o-check-circle /> برای امروز کاری ثبت نشده؛ وقت خوبیه برای برنامه‌ریزی.</div>
                    @endforelse
                </div>
            </section>

            {{-- Overdue --}}
            <section class="wm-card wm-tone-danger">
                <div class="wm-card-head">
                    <h3 class="wm-card-title"><x-heroicon-o-fire /> نیازمند رسیدگی <span class="wm-count">{{ $overdueTasksCount }}</span></h3>
                    <a class="wm-link" href="{{ $urls['tasks'] }}">مدیریت وظایف</a>
                </div>
                <div class="wm-card-body">
                    @forelse ($overdueTasks as $task)
                        <a href="{{ $taskEdit($task) }}" class="wm-row">
                            <div class="wm-row-main">
                                <div class="wm-row-title">{{ $task->title }}</div>
                                <div class="wm-row-meta">
                                    <span class="wm-money-neg"><x-heroicon-o-calendar /> {{ LocalizedDate::toJalaliDateTime($task->due_at) }}</span>
                                    @if ($task->project?->title ?? $task->client?->name) <span>{{ $task->project?->title ?? $task->client?->name }}</span> @endif
                                </div>
                            </div>
                            <span class="wm-badge wm-tone-danger">{{ $task->due_at?->diffForHumans(null, true) }} تأخیر</span>
                        </a>
                    @empty
                        <div class="wm-empty"><x-heroicon-o-face-smile /> عالیه! کار عقب‌افتاده‌ای نداری.</div>
                    @endforelse
                </div>
            </section>

            {{-- Projects --}}
            <section class="wm-card wm-tone-info">
                <div class="wm-card-head">
                    <h3 class="wm-card-title"><x-heroicon-o-briefcase /> پروژه‌های در جریان <span class="wm-count">{{ $activeProjectsCount }}</span></h3>
                    <a class="wm-link" href="{{ $urls['projects'] }}">همه‌ی پروژه‌ها</a>
                </div>
                <div class="wm-card-body">
                    @forelse ($activeProjects as $project)
                        @php $late = $project->due_date && $project->due_date->toDateString() < now(LocalizedDate::displayTimezone())->toDateString(); @endphp
                        <a href="{{ $projectEdit($project) }}" class="wm-row" style="display:block">
                            <div style="display:flex;justify-content:space-between;gap:1rem;align-items:center">
                                <div class="wm-row-main">
                                    <div class="wm-row-title">{{ $project->title }}</div>
                                    <div class="wm-row-meta">
                                        <span><x-heroicon-o-user /> {{ $project->client?->name ?? 'بدون مشتری' }}</span>
                                        <span class="{{ $late ? 'wm-money-neg' : '' }}"><x-heroicon-o-flag /> {{ LocalizedDate::toJalali($project->due_date) ?? 'بدون مهلت' }}</span>
                                    </div>
                                </div>
                                <span class="wm-badge {{ $late ? 'wm-tone-danger' : 'wm-tone-info' }}">{{ $late ? 'تأخیر' : ($projectStatus[$project->status] ?? $project->status) }}</span>
                            </div>
                            <div class="wm-progress" title="{{ $project->progress }}٪"><span style="width: {{ min(100, max(2, (int) $project->progress)) }}%"></span></div>
                        </a>
                    @empty
                        <div class="wm-empty"><x-heroicon-o-briefcase /> هنوز پروژه‌ی فعالی ثبت نشده.</div>
                    @endforelse
                </div>
            </section>

            {{-- Reminders --}}
            <section class="wm-card wm-tone-warning">
                <div class="wm-card-head">
                    <h3 class="wm-card-title"><x-heroicon-o-bell-alert /> یادآوری‌های پیش رو <span class="wm-count">{{ $upcomingReminders->count() }}</span></h3>
                    <a class="wm-link" href="{{ $urls['reminders'] }}">همه‌ی یادآوری‌ها</a>
                </div>
                <div class="wm-card-body">
                    @forelse ($upcomingReminders as $reminder)
                        <a href="{{ $reminderEdit($reminder) }}" class="wm-row">
                            <div class="wm-row-main">
                                <div class="wm-row-title">{{ $reminder->title }}</div>
                                <div class="wm-row-meta">
                                    <span><x-heroicon-o-clock /> {{ LocalizedDate::toJalaliDateTime($reminder->remind_at) }}</span>
                                    @if ($reminder->client) <span><x-heroicon-o-user /> {{ $reminder->client->name }}</span> @endif
                                </div>
                            </div>
                            @if ($reminder->remind_at->isPast())
                                <span class="wm-badge wm-tone-danger">گذشته</span>
                            @else
                                <span class="wm-badge wm-tone-warning">{{ $reminder->remind_at->diffForHumans() }}</span>
                            @endif
                        </a>
                    @empty
                        <div class="wm-empty"><x-heroicon-o-bell-slash /> یادآوری‌ای برای هفته‌ی پیش رو نداری.</div>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Month money --}}
        <section class="wm-card">
            <div class="wm-card-head">
                <h3 class="wm-card-title"><x-heroicon-o-chart-bar /> وضعیت مالی {{ $monthLabel }}</h3>
                <a class="wm-link" href="{{ $urls['reports'] }}">گزارش کامل</a>
            </div>
            <div class="wm-card-body wm-pad">
                <div class="wm-stats">
                    <div class="wm-stat wm-tone-success"><span class="wm-stat-icon"><x-heroicon-o-arrow-down-left /></span><span><div class="wm-stat-label">دریافتی</div><div class="wm-stat-value">{{ $toman($monthIncome) }}<small>تومان</small></div></span></div>
                    <div class="wm-stat wm-tone-danger"><span class="wm-stat-icon"><x-heroicon-o-arrow-up-right /></span><span><div class="wm-stat-label">هزینه</div><div class="wm-stat-value">{{ $toman($monthExpenses) }}<small>تومان</small></div></span></div>
                    <div class="wm-stat {{ $monthNet >= 0 ? 'wm-tone-success' : 'wm-tone-danger' }}"><span class="wm-stat-icon"><x-heroicon-o-scale /></span><span><div class="wm-stat-label">خالص</div><div class="wm-stat-value {{ $monthNet >= 0 ? 'wm-money-pos' : 'wm-money-neg' }}">{{ $toman($monthNet) }}<small>تومان</small></div></span></div>
                </div>
            </div>
        </section>

        @if ($delayedProjects->isNotEmpty())
            <section class="wm-card wm-tone-danger">
                <div class="wm-card-head">
                    <h3 class="wm-card-title"><x-heroicon-o-clock /> پروژه‌هایی که از مهلت گذشته‌اند <span class="wm-count">{{ $delayedProjects->count() }}</span></h3>
                </div>
                <div class="wm-card-body">
                    @foreach ($delayedProjects as $project)
                        <a href="{{ $projectEdit($project) }}" class="wm-row">
                            <div class="wm-row-main">
                                <div class="wm-row-title">{{ $project->title }}</div>
                                <div class="wm-row-meta"><span>{{ $project->client?->name ?? 'بدون مشتری' }}</span><span class="wm-money-neg">مهلت: {{ LocalizedDate::toJalali($project->due_date) }}</span></div>
                            </div>
                            <span class="wm-badge wm-tone-danger">{{ $project->progress }}٪</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
