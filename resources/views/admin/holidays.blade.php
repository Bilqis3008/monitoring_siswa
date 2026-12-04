@extends('layouts.nav.admin')

@section('title', 'Kalender Libur Nasional - Monitoring Siswa')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <script>
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
            corePlugins: { preflight: false }
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Jaga agar navbar Bootstrap tidak terpengaruh utilitas collapse Tailwind */
        .navbar-collapse.collapse {
            visibility: visible !important;
        }
    </style>
@endpush

@section('body')
@php
    $prevMonth = $monthStart->copy()->subMonth();
    $nextMonth = $monthStart->copy()->addMonth();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6">
    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl shrink-0 border border-rose-100">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-slate-800 m-0">Pengaturan Kalender Libur Nasional</h1>
                <p class="text-sm text-slate-500 mt-1 mb-0">
                    Kelola tanggal merah manual, sinkronisasi hari libur nasional Indonesia, dan aturan akhir pekan untuk absensi siswa.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('admin.holidays.index') }}" class="flex items-center gap-2">
                <select name="year" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @for($y = now()->year - 1; $y <= now()->year + 2; $y++)
                        <option value="{{ $y }}" @selected($tahun === $y)>Tahun {{ $y }}</option>
                    @endfor
                </select>
            </form>

            <form method="POST" action="{{ route('admin.holidays.sync') }}" id="formSyncHolidays">
                @csrf
                <input type="hidden" name="year" value="{{ $tahun }}">
                <button type="submit" id="btnSyncHolidays" class="inline-flex items-center gap-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-semibold text-sm px-4 py-2.5 border-0 shadow-sm transition cursor-pointer">
                    <i class="fas fa-sync-alt"></i>
                    <span>Sinkronisasi API {{ $tahun }}</span>
                </button>
            </form>

            <button type="button" onclick="openCreateHolidayModal()" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-4 py-2.5 border-0 shadow-sm transition cursor-pointer">
                <i class="fas fa-plus"></i>
                <span>Tambah Tanggal Merah</span>
            </button>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm flex items-center gap-2.5 shadow-sm">
            <i class="fas fa-check-circle text-emerald-600 text-base"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif
    @if (session('warning'))
        <div class="mb-5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-sm flex items-center gap-2.5 shadow-sm">
            <i class="fas fa-exclamation-triangle text-amber-600 text-base"></i>
            <span class="font-medium">{{ session('warning') }}</span>
        </div>
    @endif
    @if (session('error') || $errors->any())
        <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm shadow-sm">
            <div class="flex items-center gap-2.5 font-semibold">
                <i class="fas fa-times-circle text-rose-600 text-base"></i>
                <span>{{ session('error') ?? 'Periksa kembali input Anda:' }}</span>
            </div>
            @if ($errors->any())
                <ul class="mt-1.5 mb-0 pl-6 list-disc text-xs space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    {{-- Pengaturan Weekend Off & Ringkasan --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-xl {{ $weekendOff ? 'bg-blue-50 text-blue-600 border-blue-100' : 'bg-slate-100 text-slate-500 border-slate-200' }} border flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-base font-bold text-slate-800 m-0">Pengaturan Akhir Pekan (<code>weekend_off</code>)</h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $weekendOff ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                            {{ $weekendOff ? 'Sabtu - Minggu Libur' : 'Sabtu - Minggu Masuk' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1 mb-0">
                        Jika aktif, hari Sabtu &amp; Minggu otomatis ditandai libur di kalender siswa, tombol absen dinonaktifkan, dan tidak dihitung sebagai alpa.
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.holidays.weekendOff') }}" class="shrink-0">
                @csrf
                <input type="hidden" name="weekend_off" value="{{ $weekendOff ? '0' : '1' }}">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold border transition cursor-pointer {{ $weekendOff ? 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-300' }}">
                    <i class="fas {{ $weekendOff ? 'fa-toggle-on text-lg' : 'fa-toggle-off text-lg text-slate-400' }}"></i>
                    <span>{{ $weekendOff ? 'Aktif (Klik untuk Nonaktifkan)' : 'Nonaktif (Klik untuk Aktifkan)' }}</span>
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex items-center justify-between gap-3">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-400 block">Total Libur Tahun {{ $tahun }}</span>
                <div class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $holidays->count() }} Hari</div>
                <span class="text-xs text-slate-500">
                    {{ $holidays->where('is_national', true)->count() }} Nasional &bull; {{ $holidays->where('is_national', false)->count() }} Manual
                </span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-flag"></i>
            </div>
        </div>
    </div>

    {{-- Grid Kalender Bulanan + Tabel Daftar Libur --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Kalender Bulanan --}}
        <div class="xl:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-bold text-slate-800 m-0">Kalender {{ $monthStart->translatedFormat('F Y') }}</h2>
                    <p class="text-xs text-slate-400 mt-0.5 mb-0">Klik tanggal kosong untuk menambah tanggal merah.</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('admin.holidays.index', ['year' => $prevMonth->year, 'bulan' => $prevMonth->format('Y-m')]) }}"
                       class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center justify-center no-underline transition" title="Bulan Sebelumnya">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </a>
                    <a href="{{ route('admin.holidays.index', ['year' => now()->year, 'bulan' => now()->format('Y-m')]) }}"
                       class="px-2.5 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center justify-center no-underline transition">
                        Hari Ini
                    </a>
                    <a href="{{ route('admin.holidays.index', ['year' => $nextMonth->year, 'bulan' => $nextMonth->format('Y-m')]) }}"
                       class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center justify-center no-underline transition" title="Bulan Berikutnya">
                        <i class="fas fa-chevron-right text-xs"></i>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-bold text-slate-400 uppercase mb-2">
                <div>Sen</div>
                <div>Sel</div>
                <div>Rab</div>
                <div>Kam</div>
                <div>Jum</div>
                <div class="text-rose-500">Sab</div>
                <div class="text-rose-500">Min</div>
            </div>

            <div class="grid grid-cols-7 gap-1.5">
                @foreach($calendarDays as $cell)
                    @if($cell === null)
                        <div class="h-14 rounded-xl bg-slate-50/50"></div>
                    @else
                        @php
                            $hol = $cell['holiday'];
                            $isWeekendLibur = $weekendOff && $cell['is_weekend'];
                            $cellClasses = 'bg-white border-slate-200 text-slate-700 hover:border-blue-400 hover:bg-blue-50/40';
                            if ($hol) {
                                $cellClasses = 'bg-rose-50 border-rose-200 text-rose-700 hover:bg-rose-100';
                            } elseif ($isWeekendLibur) {
                                $cellClasses = 'bg-slate-100 border-slate-200 text-slate-500 hover:bg-slate-200/70';
                            }
                            if ($cell['is_today']) {
                                $cellClasses .= ' ring-2 ring-blue-500 ring-offset-1';
                            }
                        @endphp
                        <button type="button"
                                @if($hol)
                                    onclick="openEditHolidayModal({{ $hol->id }}, '{{ $hol->date->toDateString() }}', @js($hol->title), @js($hol->description ?? ''))"
                                    title="{{ $hol->title }}"
                                @else
                                    onclick="openCreateHolidayModal('{{ $cell['date'] }}')"
                                    title="Tambah libur pada {{ \Carbon\Carbon::parse($cell['date'])->translatedFormat('d F Y') }}"
                                @endif
                                class="h-14 rounded-xl border p-1.5 flex flex-col items-center justify-between text-center transition cursor-pointer {{ $cellClasses }}">
                            <span class="text-xs font-bold leading-none">{{ $cell['day'] }}</span>
                            @if($hol)
                                <span class="text-[10px] font-semibold leading-tight line-clamp-2 w-full text-rose-700">{{ Str::limit($hol->title, 14) }}</span>
                            @elseif($isWeekendLibur)
                                <span class="text-[9px] font-semibold text-slate-400">Libur</span>
                            @else
                                <span class="text-[9px] text-transparent">.</span>
                            @endif
                        </button>
                    @endif
                @endforeach
            </div>

            {{-- Legenda --}}
            <div class="flex flex-wrap items-center gap-4 mt-4 pt-3 border-t border-slate-100 text-xs text-slate-600">
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded bg-rose-100 border border-rose-300 inline-block"></span>
                    <span>Libur Nasional / Tanggal Merah</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded bg-slate-200 border border-slate-300 inline-block"></span>
                    <span>Akhir Pekan ({{ $weekendOff ? 'Libur' : 'Masuk' }})</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded bg-white border-2 border-blue-500 inline-block"></span>
                    <span>Hari Ini</span>
                </div>
            </div>
        </div>

        {{-- Daftar Hari Libur Tahun Terpilih --}}
        <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 m-0">Daftar Tanggal Merah Tahun {{ $tahun }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5 mb-0">Semua tanggal di bawah otomatis menonaktifkan absensi siswa &amp; dikecualikan dari alpa.</p>
                </div>
                <div class="relative">
                    <i class="fas fa-search text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="searchHolidayInput" placeholder="Cari nama libur..."
                           class="pl-8 pr-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 w-full sm:w-52">
                </div>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                            <th class="py-3 px-4 font-bold">Tanggal</th>
                            <th class="py-3 px-4 font-bold">Nama Hari Libur</th>
                            <th class="py-3 px-4 font-bold">Sumber</th>
                            <th class="py-3 px-4 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm" id="holidayTableBody">
                        @forelse($holidays as $h)
                            <tr class="hover:bg-slate-50/80 holiday-row" data-search="{{ strtolower($h->title . ' ' . ($h->description ?? '') . ' ' . $h->date->translatedFormat('d F Y')) }}">
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-800">{{ $h->date->translatedFormat('d M Y') }}</div>
                                    <div class="text-xs text-slate-400">{{ $h->date->translatedFormat('l') }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-slate-800">{{ $h->title }}</div>
                                    @if($h->description)
                                        <div class="text-xs text-slate-500 mt-0.5">{{ $h->description }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($h->is_national)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-100">
                                            <i class="fas fa-globe-asia text-[10px]"></i> API Nasional
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                                            <i class="fas fa-pen text-[10px]"></i> Manual
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                onclick="openEditHolidayModal({{ $h->id }}, '{{ $h->date->toDateString() }}', @js($h->title), @js($h->description ?? ''))"
                                                class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 text-xs font-semibold transition cursor-pointer" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" action="{{ route('admin.holidays.destroy', $h->id) }}" onsubmit="return confirm('Hapus hari libur {{ addslashes($h->title) }}?')" class="inline m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition cursor-pointer" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-12 px-4 text-center text-slate-400">
                                    <i class="fas fa-calendar-check text-3xl mb-2 opacity-50 block"></i>
                                    <p class="text-sm font-medium text-slate-600 mb-1">Belum ada data libur untuk tahun {{ $tahun }}</p>
                                    <p class="text-xs mb-0">Klik <strong>Sinkronisasi API {{ $tahun }}</strong> atau <strong>Tambah Tanggal Merah</strong>.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Tambah / Edit Hari Libur (Tailwind Modal) --}}
<div id="holidayFormModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="holidayModalTitle" class="text-base font-bold text-slate-800 m-0">Tambah Tanggal Merah</h3>
            <button type="button" onclick="closeHolidayModal()" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 border-0 flex items-center justify-center cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="holidayModalForm" method="POST" action="{{ route('admin.holidays.store') }}">
            @csrf
            <input type="hidden" name="_method" id="holidayFormMethod" value="POST">
            <div class="p-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Libur <span class="text-rose-600">*</span></label>
                    <input type="date" name="date" id="holidayInputDate" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Hari Libur <span class="text-rose-600">*</span></label>
                    <input type="text" name="title" id="holidayInputTitle" required placeholder="Contoh: Hari Raya Idul Fitri 1447 H"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Keterangan (Opsional)</label>
                    <textarea name="description" id="holidayInputDesc" rows="3" placeholder="Contoh: Cuti bersama / libur kantor BPS..."
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
            </div>
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeHolidayModal()" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl border-0 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openCreateHolidayModal(defaultDate = '') {
        const modal = document.getElementById('holidayFormModal');
        document.getElementById('holidayModalTitle').textContent = 'Tambah Tanggal Merah';
        document.getElementById('holidayModalForm').action = '{{ route('admin.holidays.store') }}';
        document.getElementById('holidayFormMethod').value = 'POST';
        document.getElementById('holidayInputDate').value = defaultDate;
        document.getElementById('holidayInputTitle').value = '';
        document.getElementById('holidayInputDesc').value = '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function openEditHolidayModal(id, date, title, desc) {
        const modal = document.getElementById('holidayFormModal');
        document.getElementById('holidayModalTitle').textContent = 'Edit Hari Libur';
        document.getElementById('holidayModalForm').action = '{{ url('/admin/holidays') }}/' + id;
        document.getElementById('holidayFormMethod').value = 'PUT';
        document.getElementById('holidayInputDate').value = date || '';
        document.getElementById('holidayInputTitle').value = title || '';
        document.getElementById('holidayInputDesc').value = desc || '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeHolidayModal() {
        const modal = document.getElementById('holidayFormModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('holidayFormModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeHolidayModal();
    });

    document.getElementById('searchHolidayInput')?.addEventListener('input', function() {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('#holidayTableBody .holiday-row').forEach(row => {
            const hay = row.dataset.search || '';
            row.style.display = !q || hay.includes(q) ? '' : 'none';
        });
    });

    document.getElementById('formSyncHolidays')?.addEventListener('submit', function() {
        const btn = document.getElementById('btnSyncHolidays');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Menyinkronkan...</span>';
        }
    });
</script>
@endpush
