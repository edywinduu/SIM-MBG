@php
    $today = today();
    $tomorrow = $today->copy()->addDay();
    $currentTargetDate = $targetDate ?? $today;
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
        <span class="pill pill-blue">{{ $currentTargetDate->translatedFormat('l, d F Y') }}</span>
    </div>

    <nav class="day-tabs-nav" aria-label="Pilih Hari Menu">
        @for ($offset = -2; $offset <= 2; $offset++)
            @php
                $tabDate = $tomorrow->copy()->addDays($offset);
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
    </nav>
</section>
