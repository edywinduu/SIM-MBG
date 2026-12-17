@php
    $today = today();
    $tomorrow = $today->copy()->addDay();
    $currentTargetDate = $targetDate ?? $today;
    $enableDateNavigation = (bool) ($enableDateNavigation ?? false);
    $defaultStart = $today->copy()->subDay();
    $defaultEnd = $today->copy()->addDays(3);
    $windowCenter = ($enableDateNavigation && ($currentTargetDate->lt($defaultStart) || $currentTargetDate->gt($defaultEnd)))
        ? $currentTargetDate->copy()
        : $tomorrow->copy();
    $prevDate = $currentTargetDate->copy()->subDay();
    $nextDate = $currentTargetDate->copy()->addDay();
@endphp

<section class="day-tabs-section" aria-label="Pilih Tanggal Jadwal">
    <div class="day-tabs-header">
        <div>
            <h2 class="day-tabs-title">
                <span class="material-symbols-outlined">date_range</span>
                <span>{{ $heading ?? 'Jadwal Harian SPPG' }}</span>
            </h2>
            <p class="day-tabs-sub">{{ $subtitle ?? 'Pilih tanggal untuk mengelola atau melihat data sesuai jadwal harian.' }}</p>
        </div>

        @if ($enableDateNavigation)
            <div class="day-tabs-date-controls">
                <button
                    type="button"
                    class="day-date-picker-btn"
                    id="dayDatePickerTrigger"
                    title="Buka kalender untuk memilih semua tanggal"
                    aria-label="Pilih tanggal dari kalender"
                >
                    <span class="pill pill-blue">{{ $currentTargetDate->translatedFormat('l, d F Y') }}</span>
                    <span class="day-date-picker-ico" aria-hidden="true">
                        <span class="material-symbols-outlined">calendar_month</span>
                    </span>
                </button>
                <input
                    type="date"
                    id="dayDatePickerInput"
                    class="day-date-picker-input"
                    value="{{ $currentTargetDate->toDateString() }}"
                    data-base-url="{{ route($routeName) }}"
                    aria-label="Pilih tanggal ulasan"
                >
            </div>
        @else
            <span class="pill pill-blue">{{ $currentTargetDate->translatedFormat('l, d F Y') }}</span>
        @endif
    </div>

    <nav class="day-tabs-nav" aria-label="Pilih Hari Menu">
        @if ($enableDateNavigation)
            <a
                href="{{ route($routeName, ['date' => $prevDate->toDateString()]) }}"
                class="day-tab-arrow-btn"
                title="Tanggal Sebelumnya ({{ $prevDate->translatedFormat('d M Y') }})"
                aria-label="Ke tanggal sebelumnya"
            >
                <span class="material-symbols-outlined">chevron_left</span>
            </a>
        @endif

        @for ($offset = -2; $offset <= 2; $offset++)
            @php
                $tabDate = $windowCenter->copy()->addDays($offset);
                $dayName = $tabDate->translatedFormat('l');
                $dateFormatted = $tabDate->translatedFormat('j M Y');
                $dataDay = strtolower($tabDate->format('l'));
                $isPast = $tabDate->lt($today);
                $isToday = $tabDate->isSameDay($today);
                $isTomorrow = $tabDate->isSameDay($tomorrow);
                $isCurrentSelected = $tabDate->isSameDay($currentTargetDate);
            @endphp

            <a
                href="{{ route($routeName, ['date' => $tabDate->toDateString()]) }}"
                class="day-tab-btn {{ $isCurrentSelected ? 'active' : '' }}"
                data-day="{{ $dataDay }}"
                data-date="{{ $tabDate->toDateString() }}"
            >
                <span class="day-name">{{ $dayName }}</span>
                <span class="day-date">{{ $dateFormatted }}</span>
                @if ($isPast)
                    <span class="day-state-tag past">Selesai</span>
                @elseif ($isToday)
                    <span class="day-state-tag open">Hari Ini</span>
                @elseif ($isTomorrow)
                    <span class="day-state-tag open">Besok</span>
                @else
                    <span class="day-state-tag open">Terjadwal</span>
                @endif
            </a>
        @endfor

        @if ($enableDateNavigation)
            <a
                href="{{ route($routeName, ['date' => $nextDate->toDateString()]) }}"
                class="day-tab-arrow-btn"
                title="Tanggal Berikutnya ({{ $nextDate->translatedFormat('d M Y') }})"
                aria-label="Ke tanggal berikutnya"
            >
                <span class="material-symbols-outlined">chevron_right</span>
            </a>
        @endif
    </nav>
</section>
