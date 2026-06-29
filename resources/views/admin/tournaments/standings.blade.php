@extends('admin.layouts.tournament')

@section('title', 'Grup & Bagan Klasemen - ' . $tournament->name)

@section('page-label', 'GRUP & BAGAN KLASEMEN')
@section('page-title', 'Bagan Klasemen Grup')
@section('page-subtitle')
    @if(($setting->group_count ?? 0) > 0)
        @php
            $totalTeams = 0;
            foreach($groups as $gTeams) { $totalTeams += count($gTeams); }
        @endphp
        @if($totalTeams > 0)
            Tim yang lolos:
            <span class="text-indigo-400 font-semibold">{{ $setting->getQualifiedTeamsLabel() }}</span>
        @else
            <span class="text-slate-400">Pengaturan grup sudah dibuat. Tambahkan peserta untuk melihat klasemen.</span>
        @endif
    @else
        <span class="text-slate-400">Pengaturan grup belum dibuat.</span>
    @endif
@endsection

@section('content')
            <!-- Content -->
            <div class="p-4 sm:p-6">
                <div class="grid gap-4 mb-6 sm:grid-cols-3">
                    <div class="bg-slate-900 rounded-xl border border-slate-800 p-4">
                        <p class="text-xs text-slate-400">Jumlah Grup</p>
                        <p class="text-2xl font-bold text-white">{{ $setting->group_count ?? 0 }}</p>
                    </div>
                    <div class="bg-slate-900 rounded-xl border border-slate-800 p-4">
                        <p class="text-xs text-slate-400">Tim Per Grup</p>
                        <p class="text-2xl font-bold text-white">{{ $setting->teams_per_group ?? 0 }}</p>
                    </div>
                    <div class="bg-slate-900 rounded-xl border border-slate-800 p-4">
                        <p class="text-xs text-slate-400">Tim Lolos Per Grup</p>
                        <p class="text-2xl font-bold text-green-400">{{ count($setting->qualified_teams) }}</p>
                    </div>
                </div>

                {{-- N2 — Sistem Undian terintegrasi langsung di halaman Bagan Klasemen --}}
                @if(($setting->group_count ?? 0) > 0)
                    {{-- Grid 2 kolom: Undian Otomatis | Penempatan Manual --}}
                    <div class="mb-6 grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">

                        {{-- ── Card Kiri: Sistem Undian Otomatis ── --}}
                        <div class="rounded-2xl border border-slate-800 bg-slate-900/60 h-full">
                            <button type="button"
                                    onclick="const p=this.nextElementSibling; p.classList.toggle('hidden'); this.querySelector('[data-chevron]').classList.toggle('rotate-180');"
                                    class="w-full flex items-center justify-between px-5 py-4 text-left">
                                <span class="flex items-center gap-3">
                                    <span class="text-xl">🎲</span>
                                    <span>
                                        <span class="block text-sm font-semibold text-white">Sistem Undian Grup</span>
                                        <span class="block text-xs text-slate-400">Acak penempatan tim ke grup, hasil langsung tersimpan & klasemen diperbarui.</span>
                                    </span>
                                </span>
                                <svg data-chevron class="w-5 h-5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div class="hidden px-5 pb-5">
                                @include('admin.tournaments.settings.partials.group-draw-panel', ['teams' => $drawTeams, 'groupLabels' => $drawGroupLabels])

                                {{-- Tombol undian satu-per-satu + reset --}}
                                <div class="mt-5 pt-4 border-t border-slate-700">
                                    <p id="draw-remaining-info" class="text-xs text-slate-400 mb-3 text-center"></p>
                                    <div class="flex flex-col sm:flex-row items-center gap-3 justify-center">
                                        <button id="btn-draw-next" type="button" onclick="drawNextTeam()"
                                                class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:scale-95 text-white text-sm font-bold shadow-lg shadow-indigo-900/40 transition-all duration-150 min-w-[180px]">
                                            🎲 Undi Tim
                                        </button>
                                        <button id="btn-unlock-draw" type="button" onclick="unlockGroupDraw()"
                                                class="hidden inline-flex items-center gap-2 px-4 py-3 rounded-xl bg-amber-600/20 border border-amber-500/50 text-amber-400 text-sm font-semibold hover:bg-amber-600/40 hover:text-amber-300 transition-colors">
                                            🔓 Buka Kunci
                                        </button>
                                        <button id="btn-reset-draw" type="button" onclick="resetGroupDraw()"
                                                class="inline-flex items-center gap-2 px-4 py-3 rounded-xl bg-red-600/20 border border-red-500/50 text-red-400 text-sm font-semibold hover:bg-red-600/40 hover:text-red-300 transition-colors">
                                            🗑️ Reset Undian
                                        </button>
                                    </div>
                                    <p class="text-xs text-slate-500 text-center mt-3">
                                        Tekan <strong class="text-slate-300">Undi Tim</strong> satu kali untuk mengeluarkan satu tim ke grup secara acak.
                                    </p>
                                </div>
                                <div id="draw-toast" class="draw-toast"></div>
                            </div>
                        </div>

                        {{-- ── Card Kanan: Penempatan Manual ── --}}
                        @php
                            $manualTeams  = $drawTeams ?? collect();
                            $manualLabels = $drawGroupLabels ?? [];
                        @endphp
                        <div class="rounded-2xl border border-slate-800 bg-slate-900/60 h-full">
                            <button type="button"
                                    onclick="const p=this.nextElementSibling; p.classList.toggle('hidden'); this.querySelector('[data-chevron-m]').classList.toggle('rotate-180');"
                                    class="w-full flex items-center justify-between px-5 py-4 text-left">
                                <span class="flex items-center gap-3">
                                    <span class="text-xl">✏️</span>
                                    <span>
                                        <span class="block text-sm font-semibold text-white">Penempatan Manual</span>
                                        <span class="block text-xs text-slate-400">Pilih tim dan tentukan sendiri penempatannya ke grup.</span>
                                    </span>
                                </span>
                                <svg data-chevron-m class="w-5 h-5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            @php
                                $manualAllPlaced   = $manualTeams->count() > 0 && $manualTeams->filter(fn($t) => empty($t['group_label']))->count() === 0;
                                $manualSavedServer = $setting->locked ?? false;
                                $manualLocked      = (bool)$manualSavedServer;
                            @endphp
                            <div class="hidden px-5 pb-5">

                                {{-- Status terkunci --}}
                                @if($manualLocked)
                                    <div class="mb-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-green-900/30 border border-green-600/40 text-green-300 text-xs font-semibold">
                                        <span class="text-base">🔒</span>
                                        <span>Penempatan sudah disimpan & dikunci. Klik tim di tabel klasemen untuk tukar grup.</span>
                                    </div>
                                @endif

                                {{-- Tombol Simpan — hanya aktif kalau belum dikunci --}}
                                <button id="btn-manual-save" type="button"
                                        onclick="saveManualPlacement()"
                                        @if($manualLocked) disabled @endif
                                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl
                                               {{ $manualLocked ? 'bg-slate-700 text-slate-400 cursor-not-allowed' : 'bg-emerald-600 hover:bg-emerald-500 active:scale-95 text-white' }}
                                               text-sm font-bold transition-all duration-150 disabled:opacity-60 disabled:cursor-not-allowed">
                                    {{ $manualLocked ? '🔒 Penempatan Tersimpan' : '💾 Simpan Penempatan' }}
                                </button>

                                {{-- Feedback --}}
                                <div id="manual-feedback" class="hidden mt-3 px-3 py-2 rounded-lg text-xs font-semibold text-center"></div>

                                {{-- Daftar penempatan saat ini --}}
                                <div class="mt-5 pt-4 border-t border-slate-700">
                                    <p class="text-xs font-semibold text-slate-400 mb-3 uppercase tracking-wider">Penempatan Saat Ini</p>
                                    <div id="manual-placement-list" class="space-y-1.5 max-h-52 overflow-y-auto pr-1">
                                        @foreach($manualLabels as $ml)
                                            @php $teamsInGroup = $manualTeams->filter(fn($t) => ($t['group_label'] ?? '') === $ml); @endphp
                                            @if($teamsInGroup->count() > 0)
                                                <div class="text-xs font-bold text-slate-400 mt-2 mb-1 uppercase" id="manual-group-header-{{ $ml }}">Grup {{ $ml }}</div>
                                                @foreach($teamsInGroup as $mt)
                                                    <div class="flex items-center justify-between px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700"
                                                         id="manual-list-item-{{ $mt['id'] }}">
                                                        <span class="text-sm text-white font-medium">{{ $mt['name'] }}</span>
                                                        <span class="text-xs font-bold text-indigo-400">Grup {{ $ml }}</span>
                                                    </div>
                                                @endforeach
                                            @endif
                                        @endforeach
                                        @if($manualTeams->filter(fn($t) => empty($t['group_label']))->count() > 0)
                                            <div class="text-xs font-bold text-slate-500 mt-2 mb-1 uppercase">Belum Diundi</div>
                                            @foreach($manualTeams->filter(fn($t) => empty($t['group_label'])) as $mt)
                                                <div class="flex items-center justify-between px-3 py-1.5 rounded-lg bg-slate-800/50 border border-slate-700/50"
                                                     id="manual-list-item-{{ $mt['id'] }}">
                                                    <span class="text-sm text-slate-400 font-medium">{{ $mt['name'] }}</span>
                                                    <span class="text-xs text-slate-600">—</span>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>{{-- end grid --}}
                @endif

                                <!-- Groups Grid -->
                @if(($setting->group_count ?? 0) > 0)
                    @php
                        $groupGridCols = ($setting->group_count ?? 0) <= 1 ? 'grid-cols-1' : 'grid-cols-1 lg:grid-cols-2';
                        $groupLetters  = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
                    @endphp
                    <div class="grid {{ $groupGridCols }} gap-6" id="standing-groups-grid">
                        @for($i = 1; $i <= $setting->group_count; $i++)
                            @php
                                $groupName = $groupLetters[$i - 1] ?? $i;
                                $slots = $setting->teams_per_group;
                            @endphp
                            <div class="bg-slate-900 rounded-xl border border-slate-800 overflow-hidden"
                                 id="standing-group-{{ $groupName }}">
                                <!-- Group Header -->
                                <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4 flex items-center justify-between">
                                    <h2 class="text-2xl font-bold">Grup {{ $groupName }}</h2>
                                    <span class="text-sm text-white/70" id="group-count-{{ $groupName }}"></span>
                                </div>

                                <!-- Group Table -->
                                <div class="overflow-x-auto">
                                    <table class="w-full">
                                    <thead>
                                        <tr class="bg-slate-800 border-b border-slate-700">
                                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-300">#</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold text-slate-300">TIM</th>
                                            <th class="px-4 py-3 text-center text-xs font-semibold text-slate-300">M</th>
                                            <th class="px-4 py-3 text-center text-xs font-semibold text-slate-300">W</th>
                                            <th class="px-4 py-3 text-center text-xs font-semibold text-slate-300">D</th>
                                            <th class="px-4 py-3 text-center text-xs font-semibold text-slate-300">L</th>
                                            <th class="px-4 py-3 text-center text-xs font-semibold text-slate-300">GM</th>
                                            <th class="px-4 py-3 text-center text-xs font-semibold text-slate-300">GK</th>
                                            <th class="px-4 py-3 text-center text-xs font-semibold text-slate-300">SG</th>
                                            <th class="px-4 py-3 text-right text-xs font-semibold text-slate-300">PTS</th>
                                        </tr>
                                    </thead>
                                    <tbody id="group-tbody-{{ $groupName }}">
                                        {{-- Selalu render slot kosong -- JS yang mengisi --}}
                                        @for($j = 1; $j <= $slots; $j++)
                                            <tr class="border-b border-slate-700/50 transition-colors duration-500 group-row"
                                                data-group-slot="{{ $groupName }}-{{ $j }}"
                                                data-team-name=""
                                                data-team-id=""
                                                data-group-name="{{ $groupName }}"
                                                onclick="openSwapModal(this)"
                                                title="Klik untuk pindah/tukar grup">
                                                <td class="px-4 py-3">
                                                    <span class="text-sm font-bold text-slate-600">{{ $j }}</span>
                                                </td>
                                                <td class="px-4 py-3" data-slot-name>
                                                    <p class="text-sm font-medium text-slate-600 italic">Slot {{ $j }}</p>
                                                </td>
                                                <td class="px-4 py-3 text-center text-sm text-slate-700">-</td>
                                                <td class="px-4 py-3 text-center text-sm text-slate-700">-</td>
                                                <td class="px-4 py-3 text-center text-sm text-slate-700">-</td>
                                                <td class="px-4 py-3 text-center text-sm text-slate-700">-</td>
                                                <td class="px-4 py-3 text-center text-sm text-slate-700">-</td>
                                                <td class="px-4 py-3 text-center text-sm text-slate-700">-</td>
                                                <td class="px-4 py-3 text-center text-sm text-slate-700">-</td>
                                                <td class="px-4 py-3 text-right text-sm text-slate-700">-</td>
                                            </tr>
                                        @endfor
                                    </tbody>
                                    </table>
                                </div>

                                <!-- Legend -->
                                <div class="bg-slate-800/50 px-6 py-4 border-t border-slate-700">
                                    <p class="text-xs text-slate-500 italic" id="legend-{{ $groupName }}">
                                        Menunggu hasil undian...
                                    </p>
                                </div>
                            </div>
                        @endfor
                    </div>
                @else
                    <div class="rounded-[2rem] border border-slate-800 bg-slate-950/95 p-12 text-center">
                        <p class="text-2xl font-semibold text-white">Pengaturan grup belum dibuat.</p>
                        <p class="mt-3 text-slate-400">Silakan atur jumlah grup dan tim terlebih dahulu di menu <span class="font-semibold">Pengaturan Turnamen</span>.</p>
                    </div>
                @endif

                {{-- JS: isi slot dari data DB (jika sudah ada) + live update saat undian --}}
                @php
                    $jsGroupLetters = array_slice(["A","B","C","D","E","F","G","H"], 0, (int)($setting->group_count ?? 0));
                    $jsExisting = $drawTeams ?? collect();
$jsStandings = collect($groups)->map(fn($rows, $g) => collect($rows)->map(fn($r) => array_merge($r, ['group_label' => $g])))->flatten(1)->values();
                @endphp
                <script>
                (function () {
                    var EXISTING     = @json($jsExisting);
var STANDINGS    = @json($jsStandings);
                    var GROUP_LETTERS = @json($jsGroupLetters);
                    var DRAW_NEXT_URL   = '{{ route("admin.tournaments.draw.next", $tournament) }}';
                    var DRAW_RESET_URL  = '{{ route("admin.tournaments.draw.reset", $tournament) }}';
                    var DRAW_UNLOCK_URL = '{{ route("admin.tournaments.draw.unlock", $tournament) }}';
                    var MANUAL_URL    = '{{ route("tournaments.participants.assignGroup", [$tournament, ":id"]) }}'.replace('%3Aid', ':id');
                    var CSRF_TOKEN   = '{{ csrf_token() }}';

                    // Slot counter per grup
                    var groupNextSlot = {};
                    GROUP_LETTERS.forEach(function(g) { groupNextSlot[g] = 1; });

                    function fillSlot(groupLabel, teamName, animate, teamId) {
    var slotIdx = groupNextSlot[groupLabel];
    if (!slotIdx) return;
    var row = document.querySelector('[data-group-slot="' + groupLabel + '-' + slotIdx + '"]');
    if (!row) return;

    var nameTd = row.querySelector('[data-slot-name]') || row.querySelectorAll('td')[1];
    var cls    = animate ? 'text-sm font-medium text-white draw-entered' : 'text-sm font-medium text-white';
    nameTd.innerHTML = '<p class="' + cls + '">' + escHtml(teamName) + '</p>';
    row.dataset.teamName = teamName;
    if (teamId !== undefined) row.dataset.teamId = teamId;

    // Ambil data standings dari PHP $groups
    var standing = STANDINGS.find(function(s) { return s.name === teamName; });
    var sg = standing ? (standing.goal_difference >= 0 ? '+' : '') + standing.goal_difference : '+0';
    var vals = standing
        ? [String(standing.played), String(standing.wins), String(standing.draws), String(standing.losses), String(standing.goals_scored), String(standing.goals_conceded), sg, String(standing.points)]
        : ['0','0','0','0','0','0','+0','0'];

    var tds  = row.querySelectorAll('td');
    for (var k = 2; k < tds.length; k++) {
        tds[k].textContent = vals[k - 2] !== undefined ? vals[k - 2] : '0';
        tds[k].className   = 'px-4 py-3 text-center text-sm ' +
            (k === tds.length - 1 ? 'font-bold text-right text-indigo-400' : 'text-slate-300');
    }

    groupNextSlot[groupLabel]++;
    var countEl = document.getElementById('group-count-' + groupLabel);
    if (countEl) countEl.textContent = (groupNextSlot[groupLabel] - 1) + ' tim';

    var legendEl = document.getElementById('legend-' + groupLabel);
    if (legendEl) legendEl.textContent = 'M = PERTANDINGAN | W = MENANG | D = SERI | L = KALAH | GM = GOL MASUK | GK = GOL KEMASUKAN | SG = SELISIH GOL | PTS = POIN';
}

                    // ── Load existing dari DB saat halaman pertama kali dibuka ─────────────
                    var byGroup = {};
                    GROUP_LETTERS.forEach(function(g) { byGroup[g] = []; });
                    EXISTING.forEach(function(t) {
                        if (t.group_label && byGroup[t.group_label] !== undefined)
                            byGroup[t.group_label].push({ name: t.name, id: t.id });
                    });
                    GROUP_LETTERS.forEach(function(g) {
                        byGroup[g].forEach(function(t) { fillSlot(g, t.name, false, t.id); });
                    });

                    // Hitung sisa tim yang belum diundi dari EXISTING
                    var totalTeams   = EXISTING.length;
                    var assignedCount = EXISTING.filter(function(t) { return t.group_label; }).length;
                    var remaining    = totalTeams - assignedCount;
                    syncDrawButton(remaining);

                    // ── Undian satu tim ───────────────────────────────────────────────────
                    window.drawNextTeam = function () {
                        var btn = document.getElementById('btn-draw-next');
                        if (!btn || btn.disabled) return;
                        btn.disabled = true;
                        btn.innerHTML = '<span class="animate-spin inline-block mr-2">🎲</span> Mengundi...';

                        fetch(DRAW_NEXT_URL, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': CSRF_TOKEN,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({})
                        })
                        .then(function(res) { return res.json(); })
                        .then(function(data) {
                            if (!data.success) {
                                if (data.finished) {
                                    syncDrawButton(0);
                                } else {
                                    alert(data.message || 'Terjadi kesalahan.');
                                    btn.disabled = false;
                                    btn.innerHTML = '🎲 Undi Tim';
                                }
                                return;
                            }

                            // Highlight baris yang akan diisi
                            var targetRow = document.querySelector('[data-group-slot="' + data.groupLabel + '-' + groupNextSlot[data.groupLabel] + '"]');
                            if (targetRow) {
                                targetRow.classList.add('bg-indigo-900/40');
                                setTimeout(function() { targetRow.classList.remove('bg-indigo-900/40'); }, 900);
                            }

                            fillSlot(data.groupLabel, data.teamName, true, data.teamId || '');

                            // Tampilkan notif kecil hasil undian
                            showDrawToast(data.teamName, data.groupLabel);

                            remaining = data.remaining;
                            syncDrawButton(remaining);

                            if (data.isLast) {
                                showDrawToast('Undian selesai! Jadwal grup telah dibuat.', null, true);
                                // Otomatis kunci setelah undian selesai jika belum dikunci
                                setTimeout(function() {
                                    if (!PLACEMENT_LOCKED) applyLockState();
                                }, 1200);
                            }
                        })
                        .catch(function(err) {
                            console.error('drawNextTeam error:', err);
                            alert('Gagal menghubungi server. Coba lagi.');
                            btn.disabled = false;
                            btn.innerHTML = '🎲 Undi Tim';
                        });
                    };

                    // ── Sync state tombol undian ──────────────────────────────────────────
                    function syncDrawButton(rem) {
                        var btn   = document.getElementById('btn-draw-next');
                        var info  = document.getElementById('draw-remaining-info');
                        if (!btn) return;

                        if (rem <= 0) {
                            btn.disabled = true;
                            btn.innerHTML = '✅ Semua Tim Sudah Diundi';
                            btn.className = btn.className.replace(/bg-indigo-\S+/g, '').replace(/hover:bg-indigo-\S+/g, '');
                            btn.classList.add('bg-slate-700', 'text-slate-400', 'cursor-not-allowed');
                        } else {
                            btn.disabled = false;
                            btn.innerHTML = '🎲 Undi Tim';
                            if (info) info.textContent = rem + ' tim belum diundi';
                        }
                    }

                    // ── Toast notifikasi hasil undian ─────────────────────────────────────
                    function showDrawToast(teamName, groupLabel, isFinal) {
                        var toast = document.getElementById('draw-toast');
                        if (!toast) return;
                        if (isFinal) {
                            toast.textContent = '🏆 ' + teamName;
                            toast.className = 'draw-toast draw-toast--final';
                        } else {
                            toast.textContent = '🎲 ' + teamName + ' → Grup ' + groupLabel;
                            toast.className = 'draw-toast draw-toast--show';
                        }
                        clearTimeout(toast._timer);
                        toast._timer = setTimeout(function() {
                            toast.className = 'draw-toast';
                        }, 3000);
                    }

                    // ── Reset undian ──────────────────────────────────────────────────────
                    window.resetGroupDraw = function () {
                        if (!confirm('Yakin ingin mereset semua penempatan grup? Semua tim akan dikembalikan ke slot kosong dan jadwal grup akan dihapus.')) return;

                        var btn = document.getElementById('btn-reset-draw');
                        if (btn) { btn.disabled = true; btn.textContent = 'Mereset...'; }

                        fetch(DRAW_RESET_URL, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': CSRF_TOKEN,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({})
                        })
                        .then(function(res) { return res.json(); })
                        .then(function(data) {
                            if (data.success || data.message) {
                                document.dispatchEvent(new CustomEvent('draw:reset'));
                            } else {
                                alert('Gagal mereset: ' + (data.error || 'Unknown error'));
                            }
                        })
                        .catch(function() {
                            document.dispatchEvent(new CustomEvent('draw:reset'));
                        })
                        .finally(function() {
                            if (btn) { btn.disabled = false; btn.innerHTML = '🗑️ Reset Undian'; }
                        });
                    };

                    // ── draw:reset => kosongkan semua slot ────────────────────────────────
                    document.addEventListener('draw:reset', function () {
                        GROUP_LETTERS.forEach(function(g) { groupNextSlot[g] = 1; });

                        document.querySelectorAll('[data-group-slot]').forEach(function(row) {
                            var parts  = row.dataset.groupSlot.split('-');
                            var g      = parts[0];
                            var idx    = parts[1];
                            var nameTd = row.querySelector('[data-slot-name]') || row.querySelectorAll('td')[1];

                            row.dataset.teamName = '';
                            row.className = 'border-b border-slate-700/50 transition-colors duration-500';
                            nameTd.innerHTML = '<p class="text-sm font-medium text-slate-600 italic">Slot ' + idx + '</p>';

                            var tds = row.querySelectorAll('td');
                            for (var k = 2; k < tds.length; k++) {
                                tds[k].textContent = '-';
                                tds[k].className = 'px-4 py-3 text-center text-sm text-slate-700';
                            }

                            var countEl = document.getElementById('group-count-' + g);
                            if (countEl) countEl.textContent = '';

                            var legendEl = document.getElementById('legend-' + g);
                            if (legendEl) legendEl.textContent = 'Menunggu hasil undian...';
                        });

                        remaining = totalTeams;
                        syncDrawButton(remaining);
                    });

                    // ── draw:placed (legacy support) ──────────────────────────────────────
                    document.addEventListener('draw:placed', function (e) {
                        var row = document.querySelector('[data-group-slot="' + e.detail.groupLabel + '-' + groupNextSlot[e.detail.groupLabel] + '"]');
                        if (row) { row.classList.add('bg-indigo-900/40'); setTimeout(function() { row.classList.remove('bg-indigo-900/40'); }, 800); }
                        fillSlot(e.detail.groupLabel, e.detail.teamName, true, e.detail.teamId || '');
                    });

                    // ── Penempatan Manual ────────────────────────────────────────────────

                    // ── Status locked (dari server) ──────────────────────────────────────
                    var PLACEMENT_LOCKED = {{ ($setting->locked ?? false) ? 'true' : 'false' }};

                    // Terapkan lock state saat halaman pertama kali dibuka
                    if (PLACEMENT_LOCKED) {
                        document.body.classList.add('draw-locked');
                        applyLockState();
                    }

                    function applyLockState() {
                        PLACEMENT_LOCKED = true;
                        // Kunci tombol manual save
                        var saveBtn = document.getElementById('btn-manual-save');
                        if (saveBtn) {
                            saveBtn.disabled = true;
                            saveBtn.innerHTML = '🔒 Penempatan Tersimpan';
                            saveBtn.className = saveBtn.className
                                .replace(/bg-emerald-\S+/g,'').replace(/hover:bg-emerald-\S+/g,'')
                                .replace(/active:\S+/g,'').replace(/text-white/g,'text-slate-400');
                            saveBtn.classList.add('bg-slate-700','cursor-not-allowed');
                        }
                        // Kunci tombol undian otomatis
                        var drawBtn = document.getElementById('btn-draw-next');
                        if (drawBtn) {
                            drawBtn.disabled = true;
                            drawBtn.innerHTML = '🔒 Undian Terkunci';
                            drawBtn.className = drawBtn.className
                                .replace(/bg-indigo-\S+/g,'').replace(/hover:bg-indigo-\S+/g,'')
                                .replace(/shadow-\S+/g,'');
                            drawBtn.classList.add('bg-slate-700','text-slate-400','cursor-not-allowed');
                        }
                        var resetBtn = document.getElementById('btn-reset-draw');
                        if (resetBtn) { resetBtn.disabled = true; resetBtn.classList.add('opacity-40','cursor-not-allowed'); }
                        // Tampilkan tombol Buka Kunci
                        var unlockBtn = document.getElementById('btn-unlock-draw');
                        if (unlockBtn) { unlockBtn.classList.remove('hidden'); }
                        // Kunci swap di tabel: nonaktifkan onclick + CSS hover pensil
                        document.body.classList.add('draw-locked');
                        document.querySelectorAll('.group-row').forEach(function(r) {
                            r.removeAttribute('onclick');
                            r.style.cursor = 'default';
                            r.title = '';
                        });
                    }

                    function applyUnlockState() {
                        PLACEMENT_LOCKED = false;

                        // Tombol undian
                        var drawBtn = document.getElementById('btn-draw-next');
                        if (drawBtn) {
                            drawBtn.disabled  = false;
                            drawBtn.innerHTML = '🎲 Undi Tim';
                            drawBtn.className = 'inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:scale-95 text-white text-sm font-bold shadow-lg shadow-indigo-900/40 transition-all duration-150 min-w-[180px]';
                        }

                        // Tombol reset
                        var resetBtn = document.getElementById('btn-reset-draw');
                        if (resetBtn) {
                            resetBtn.disabled = false;
                            resetBtn.classList.remove('opacity-40', 'cursor-not-allowed');
                        }

                        // Tombol simpan manual
                        var saveBtn = document.getElementById('btn-manual-save');
                        if (saveBtn) {
                            saveBtn.disabled  = false;
                            saveBtn.innerHTML = '💾 Simpan Penempatan';
                            saveBtn.className = 'w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 active:scale-95 text-white text-sm font-bold transition-all duration-150 disabled:opacity-60 disabled:cursor-not-allowed';
                        }

                        // Sembunyikan tombol Buka Kunci
                        var unlockBtn = document.getElementById('btn-unlock-draw');
                        if (unlockBtn) { unlockBtn.classList.add('hidden'); }

                        // Aktifkan kembali hover & klik di tabel klasemen
                        document.body.classList.remove('draw-locked');
                        document.querySelectorAll('.group-row').forEach(function(r) {
                            if (r.dataset.teamName) {
                                r.setAttribute('onclick', 'openSwapModal(this)');
                                r.style.cursor = '';
                                r.title = 'Klik untuk pindah/tukar grup';
                            }
                        });
                    }

                    window.unlockGroupDraw = function () {
                        var btn = document.getElementById('btn-unlock-draw');
                        if (btn) { btn.disabled = true; }

                        // Langsung terapkan UI unlock tanpa tunggu server
                        applyUnlockState();

                        // Sinkronisasi ke server di background
                        fetch(DRAW_UNLOCK_URL, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': CSRF_TOKEN,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({})
                        })
                        .then(function(res) { return res.json(); })
                        .then(function(data) {
                            if (!data.success) {
                                // Rollback jika server gagal
                                applyLockState();
                                alert(data.error || 'Gagal membuka kunci.');
                            }
                        })
                        .catch(function() {
                            // Rollback jika koneksi error
                            applyLockState();
                            alert('Koneksi error. Coba lagi.');
                        });
                    };

                    window.saveManualPlacement = function () {
                        if (PLACEMENT_LOCKED) return;

                        var btn = document.getElementById('btn-manual-save');
                        btn.disabled  = true;
                        btn.innerHTML = '⏳ Menyimpan...';

                        // Kumpulkan semua tim yang sudah punya group_label dari EXISTING
                        var unplaced = EXISTING.filter(function(t) { return !t.group_label; });
                        if (unplaced.length > 0) {
                            showManualFeedback('⚠️ Masih ada ' + unplaced.length + ' tim belum ditempatkan ke grup!', 'error');
                            btn.disabled  = false;
                            btn.innerHTML = '💾 Simpan Penempatan';
                            return;
                        }

                        // Panggil endpoint simpan / finalize
                        var SAVE_URL = '{{ route("admin.tournaments.draw.save", $tournament) }}';
                        fetch(SAVE_URL, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': CSRF_TOKEN,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ confirmed: true })
                        })
                        .then(function(res) { return res.json(); })
                        .then(function(data) {
                            if (data.success || data.message) {
                                showManualFeedback('✅ Penempatan berhasil disimpan & dikunci!', 'success');
                                setTimeout(function() { applyLockState(); }, 800);
                            } else {
                                showManualFeedback('❌ Gagal: ' + (data.error || 'Error'), 'error');
                                btn.disabled  = false;
                                btn.innerHTML = '💾 Simpan Penempatan';
                            }
                        })
                        .catch(function() {
                            showManualFeedback('❌ Koneksi error. Coba lagi.', 'error');
                            btn.disabled  = false;
                            btn.innerHTML = '💾 Simpan Penempatan';
                        });
                    };

                    function showManualFeedback(msg, type) {
                        var el = document.getElementById('manual-feedback');
                        if (!el) return;
                        el.textContent = msg;
                        el.className = 'mt-3 px-3 py-2 rounded-lg text-xs font-semibold text-center ' +
                            (type === 'success'
                                ? 'bg-green-900/40 border border-green-600/50 text-green-300'
                                : 'bg-red-900/40 border border-red-600/50 text-red-300');
                        el.classList.remove('hidden');
                        clearTimeout(el._t);
                        el._t = setTimeout(function() { el.classList.add('hidden'); }, 3500);
                    }

                    function updateManualList(teamId, teamName, groupLabel) {
                        var list = document.getElementById('manual-placement-list');
                        if (!list) return;
                        // Hapus item lama tim ini dari list
                        var old = document.getElementById('manual-list-item-' + teamId);
                        if (old) old.remove();
                        // Cari atau buat header grup
                        var headerId = 'manual-group-header-' + groupLabel;
                        var header = document.getElementById(headerId);
                        if (!header) {
                            header = document.createElement('div');
                            header.id = headerId;
                            header.className = 'text-xs font-bold text-slate-400 mt-2 mb-1 uppercase';
                            header.textContent = 'Grup ' + groupLabel;
                            list.appendChild(header);
                        }
                        // Buat item baru
                        var item = document.createElement('div');
                        item.id = 'manual-list-item-' + teamId;
                        item.className = 'flex items-center justify-between px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700';
                        item.innerHTML = '<span class="text-sm text-white font-medium">' + escHtml(teamName) + '</span>' +
                            '<span class="text-xs font-bold text-indigo-400">Grup ' + escHtml(groupLabel) + '</span>';
                        header.after(item);
                    }

                    function refreshStandingForTeam(teamId, teamName, newGroup) {
                        // Cari baris yang berisi tim ini di tabel standing
                        var allRows = document.querySelectorAll('[data-group-slot]');
                        var targetRow = null;
                        allRows.forEach(function(row) {
                            if (row.dataset.teamName === teamName) {
                                // Kosongkan baris lama
                                var parts  = row.dataset.groupSlot.split('-');
                                var oldGroup = parts[0];
                                var nameTd = row.querySelector('[data-slot-name]') || row.querySelectorAll('td')[1];
                                row.dataset.teamName = '';
                                nameTd.innerHTML = '<p class="text-sm font-medium text-slate-600 italic">Slot ' + parts[1] + '</p>';
                                var tds = row.querySelectorAll('td');
                                for (var k = 2; k < tds.length; k++) {
                                    tds[k].textContent = '-';
                                    tds[k].className = 'px-4 py-3 text-center text-sm text-slate-700';
                                }
                                var badge = nameTd.querySelector('.lolos-badge');
                                if (badge) badge.remove();
                            }
                        });
                        // Isi ke slot berikutnya di grup baru via event draw:placed
                        document.dispatchEvent(new CustomEvent('draw:placed', {
                            detail: { teamName: teamName, groupLabel: newGroup }
                        }));
                    }

                    function escHtml(str) {
                        return String(str)
                            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
                            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
                    }
                })();
                </script>

                <style>
                .draw-entered { animation: drawPop 0.4s cubic-bezier(0.34,1.56,0.64,1) forwards; }
                @keyframes drawPop {
                    0%   { opacity:0; transform:scale(0.85) translateY(6px); }
                    100% { opacity:1; transform:scale(1) translateY(0); }
                }

                /* Toast notifikasi hasil undian */
                .draw-toast {
                    position: fixed;
                    bottom: 2rem;
                    left: 50%;
                    transform: translateX(-50%) translateY(120%);
                    background: #1e1b4b;
                    border: 1px solid #6366f1;
                    color: #e0e7ff;
                    padding: 0.75rem 1.5rem;
                    border-radius: 9999px;
                    font-size: 0.95rem;
                    font-weight: 600;
                    white-space: nowrap;
                    box-shadow: 0 8px 32px rgba(99,102,241,0.4);
                    transition: transform 0.35s cubic-bezier(0.34,1.56,0.64,1), opacity 0.3s;
                    opacity: 0;
                    z-index: 9999;
                    pointer-events: none;
                }
                .draw-toast--show {
                    transform: translateX(-50%) translateY(0);
                    opacity: 1;
                }
                .draw-toast--final {
                    transform: translateX(-50%) translateY(0);
                    opacity: 1;
                    background: #14532d;
                    border-color: #22c55e;
                    color: #bbf7d0;
                    box-shadow: 0 8px 32px rgba(34,197,94,0.35);
                }
                </style>


                <!-- Tournament Mode: Qualified Teams Summary -->
                @if($competitionType === 'tournament')
                    <div class="mt-8 bg-slate-900 rounded-xl border border-slate-800 p-6">
                        <h3 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                            Tim yang Lolos ke Babak Berikutnya
                        </h3>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                            @foreach($groups as $groupName => $teamsList)
                                @foreach($teamsList as $team)
                                    @if($setting->isQualified($team['ranking']))
                                        <div class="bg-green-900/20 border border-green-500/30 rounded-lg p-3">
                                            <p class="text-sm font-semibold text-green-300">{{ $team['name'] }}</p>
                                            <p class="text-xs text-green-200">Grup {{ $groupName }} - Ranking {{ $team['ranking'] }}</p>
                                        </div>
                                    @endif
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @else
                    <!-- League Mode: Categories Summary (berdampingan) -->
                    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <!-- Champions -->
                        <div class="bg-slate-900 rounded-xl border border-slate-800 p-5">
                            <h3 class="text-base font-bold text-white mb-3 flex items-center gap-2">
                                <span class="text-xl">👑</span>
                                <span>Champions</span>
                            </h3>
                            <div class="space-y-2">
                                @php $found = false; @endphp
                                @foreach($groups as $groupName => $teamsList)
                                    @foreach($teamsList as $team)
                                        @if($team['ranking'] === 1)
                                            <div class="bg-yellow-900/30 border border-yellow-500/50 rounded-lg p-3">
                                                <p class="text-sm font-semibold text-yellow-300">{{ $team['name'] }}</p>
                                                <p class="text-xs text-yellow-200">Grup {{ $groupName }}</p>
                                            </div>
                                            @php $found = true; @endphp
                                        @endif
                                    @endforeach
                                @endforeach
                                @if(!$found)
                                    <p class="text-sm text-slate-400 py-2">Tidak ada data</p>
                                @endif
                            </div>
                        </div>

                        <!-- Runner-up -->
                        <div class="bg-slate-900 rounded-xl border border-slate-800 p-5">
                            <h3 class="text-base font-bold text-white mb-3 flex items-center gap-2">
                                <span class="text-xl">🥈</span>
                                <span>Runner-up</span>
                            </h3>
                            <div class="space-y-2">
                                @php $found = false; @endphp
                                @foreach($groups as $groupName => $teamsList)
                                    @foreach($teamsList as $team)
                                        @if($team['ranking'] === 2)
                                            <div class="bg-gray-700/30 border border-gray-400/50 rounded-lg p-3">
                                                <p class="text-sm font-semibold text-gray-300">{{ $team['name'] }}</p>
                                                <p class="text-xs text-gray-200">Grup {{ $groupName }}</p>
                                            </div>
                                            @php $found = true; @endphp
                                        @endif
                                    @endforeach
                                @endforeach
                                @if(!$found)
                                    <p class="text-sm text-slate-400 py-2">Tidak ada data</p>
                                @endif
                            </div>
                        </div>

                        <!-- Third Place -->
                        <div class="bg-slate-900 rounded-xl border border-slate-800 p-5">
                            <h3 class="text-base font-bold text-white mb-3 flex items-center gap-2">
                                <span class="text-xl">🥉</span>
                                <span>Third Place</span>
                            </h3>
                            <div class="space-y-2">
                                @php $found = false; @endphp
                                @foreach($groups as $groupName => $teamsList)
                                    @foreach($teamsList as $team)
                                        @if($team['ranking'] === 3)
                                            <div class="bg-orange-900/30 border border-orange-600/50 rounded-lg p-3">
                                                <p class="text-sm font-semibold text-orange-300">{{ $team['name'] }}</p>
                                                <p class="text-xs text-orange-200">Grup {{ $groupName }}</p>
                                            </div>
                                            @php $found = true; @endphp
                                        @endif
                                    @endforeach
                                @endforeach
                                @if(!$found)
                                    <p class="text-sm text-slate-400 py-2">Tidak ada data</p>
                                @endif
                            </div>
                        </div>

                        <!-- Relegation -->
                        <div class="bg-slate-900 rounded-xl border border-slate-800 p-5">
                            <h3 class="text-base font-bold text-white mb-3 flex items-center gap-2">
                                <span class="text-xl">↓</span>
                                <span>Relegation</span>
                            </h3>
                            <div class="space-y-2">
                                @php $found = false; @endphp
                                @if(!empty($setting->relegated_teams))
                                    @foreach($groups as $groupName => $teamsList)
                                        @foreach($teamsList as $team)
                                            @if(in_array($team['ranking'], $setting->relegated_teams))
                                                <div class="bg-red-900/20 border border-red-500/50 rounded-lg p-3">
                                                    <p class="text-sm font-semibold text-red-300">{{ $team['name'] }}</p>
                                                    <p class="text-xs text-red-200">Grup {{ $groupName }} - Ranking {{ $team['ranking'] }}</p>
                                                </div>
                                                @php $found = true; @endphp
                                            @endif
                                        @endforeach
                                    @endforeach
                                @endif
                                @if(!$found)
                                    <p class="text-sm text-slate-400 py-2">Tidak ada degradasi</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <!-- League Playoff: Promotion Bracket -->
                @if($hasPlayoffPromotion && !empty($playoffPromotionTeams))
                    <div class="mt-8 bg-slate-900 rounded-xl border border-slate-800 overflow-hidden">
                        <div class="bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-4">
                            <h2 class="text-2xl font-bold">Bracket Gugur - Play Off Promosi</h2>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                                @foreach($playoffPromotionTeams as $slot => $team)
                                    <div class="bg-sky-900/20 border border-sky-500/50 rounded-lg p-3">
                                        <p class="text-sm font-semibold text-sky-300">{{ $team }}</p>
                                        <p class="text-xs text-sky-200">{{ $slot }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <!-- League Playoff: Relegation Bracket -->
                @if($hasPlayoffRelegation && !empty($playoffRelegationTeams))
                    <div class="mt-8 bg-slate-900 rounded-xl border border-slate-800 overflow-hidden">
                        <div class="bg-gradient-to-r from-red-600 to-rose-600 px-6 py-4">
                            <h2 class="text-2xl font-bold">Bracket Gugur - Play Off Degradasi</h2>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                                @foreach($playoffRelegationTeams as $slot => $team)
                                    <div class="bg-red-900/20 border border-red-500/50 rounded-lg p-3">
                                        <p class="text-sm font-semibold text-red-300">{{ $team }}</p>
                                        <p class="text-xs text-red-200">{{ $slot }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Info Card -->
                <div class="mt-6 bg-indigo-900/20 border border-indigo-500/30 rounded-lg p-4">
                    <p class="text-sm text-indigo-200">
                        <strong>💡 Info:</strong>
                        @if($competitionType === 'league')
                            Sistem Liga menampilkan kategori Champions (Peringkat 1) dan Relegation.
                        @else
                            Pengaturan kelolosan grup dapat diubah di menu <span class="font-semibold">Pengaturan Turnamen</span>. Setiap perubahan akan langsung mempengaruhi tampilan klasemen ini.
                        @endif
                    </p>
                </div>
            </div>

{{-- ── Modal Tukar Grup 2-Step ── --}}
<div id="swap-modal"
     class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/70 backdrop-blur-sm hidden"
     onclick="if(event.target===this)closeSwapModal()">
    <div class="bg-slate-900 border border-slate-700 rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6 relative">
        <!-- Close -->
        <button onclick="closeSwapModal()"
                class="absolute top-3 right-3 text-slate-500 hover:text-white transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <!-- Header -->
        <h3 class="text-base font-bold text-white mb-1">⇄ Pindah / Tukar Grup</h3>
        <div class="flex items-center gap-2 mb-4">
            <span id="step-dot-1" class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-bold flex items-center justify-center">1</span>
            <span class="text-xs text-slate-400">Pilih Grup</span>
            <span class="text-slate-700 text-xs">──</span>
            <span id="step-dot-2" class="w-5 h-5 rounded-full bg-slate-700 text-slate-400 text-[10px] font-bold flex items-center justify-center">2</span>
            <span id="step-label-2" class="text-xs text-slate-600">Pilih Tim Tukar</span>
        </div>

        <!-- Tim yang dipilih (selalu tampil) -->
        <div class="mb-4 px-4 py-3 rounded-xl bg-slate-800 border border-indigo-500/40">
            <p class="text-xs text-slate-400">Tim yang dipilih</p>
            <p id="swap-team-name" class="text-sm font-bold text-white mt-0.5">—</p>
            <p id="swap-current-group" class="text-xs text-indigo-400 mt-0.5"></p>
        </div>

        {{-- STEP 1: Pilih Grup Tujuan --}}
        <div id="swap-step-1">
            <label class="block text-xs text-slate-400 mb-2">Grup Tujuan</label>
            <div id="swap-group-buttons" class="grid grid-cols-4 gap-2"></div>
        </div>

        {{-- STEP 2: Pilih Tim yang Ditukar (hanya muncul kalau grup penuh) --}}
        <div id="swap-step-2" class="hidden">
            <div class="flex items-center gap-2 mb-2">
                <button onclick="backToStep1()" class="text-xs text-indigo-400 hover:text-indigo-300 flex items-center gap-1">
                    ← Ganti Grup
                </button>
                <span class="text-xs text-slate-500">|</span>
                <span id="swap-step2-heading" class="text-xs text-slate-400"></span>
            </div>
            <p class="text-xs text-slate-500 mb-3">Pilih tim dari grup tujuan yang akan ditukar posisinya.</p>
            <div id="swap-partner-list" class="space-y-2 max-h-48 overflow-y-auto pr-1"></div>
        </div>

        <!-- Konfirmasi ringkasan sebelum submit -->
        <div id="swap-summary" class="hidden mt-4 px-3 py-3 rounded-xl bg-slate-800 border border-slate-700 text-xs text-slate-300 space-y-1">
            <p id="swap-summary-text"></p>
        </div>

        <div id="swap-feedback" class="hidden mt-3 px-3 py-2 rounded-lg text-xs font-semibold text-center"></div>

        <!-- Tombol aksi -->
        <button id="btn-swap-confirm" onclick="confirmSwap()" disabled
                class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:scale-95 text-white text-sm font-bold transition-all duration-150 disabled:opacity-50 disabled:cursor-not-allowed">
            ✅ Konfirmasi Pindah
        </button>
    </div>
</div>

<script>
// ── Swap Modal 2-Step ────────────────────────────────────────────────────────
(function () {
    var _swapSourceRow   = null;
    var _swapSourceGroup = null;
    var _swapTeamName    = '';
    var _swapTeamId      = '';
    var _swapTargetGroup = null;
    var _swapPartnerRow  = null;
    var _swapPartnerName = '';
    var _swapPartnerId   = '';
    var _swapIsFull      = false;

    var MANUAL_URL_SWAP  = '{{ route("tournaments.participants.assignGroup", [$tournament, ":id"]) }}'.replace('%3Aid', ':id');
    var CSRF_SWAP        = '{{ csrf_token() }}';
    var GROUP_LETTERS_SWAP = @json($jsGroupLetters ?? []);
    var MAX_PER_GROUP    = {{ $setting->teams_per_group ?? 0 }};

    /* ── helpers DOM ──────────────────────────────────────────────────── */
    function getTeamsInGroup(g) {
        var rows = document.querySelectorAll('[data-group-slot^="' + g + '-"]');
        var out = [];
        rows.forEach(function(r) {
            if (r.dataset.teamName && r.dataset.teamName.trim() !== '')
                out.push({ row: r, name: r.dataset.teamName, id: r.dataset.teamId || '' });
        });
        return out;
    }

    function findEmptySlot(g) {
        var rows = document.querySelectorAll('[data-group-slot^="' + g + '-"]');
        for (var i = 0; i < rows.length; i++) {
            if (!rows[i].dataset.teamName || rows[i].dataset.teamName.trim() === '') return rows[i];
        }
        return null;
    }

    function domFillRow(row, name, id, animate) {
        var slot = (row.dataset.groupSlot || '').split('-')[1];
        var td   = row.querySelector('[data-slot-name]') || row.querySelectorAll('td')[1];
        td.innerHTML = '<p class="text-sm font-medium text-white' + (animate ? ' draw-entered' : '') + '">' + esc(name) + '</p>';
        row.dataset.teamName = name;
        row.dataset.teamId   = id;
        var tds  = row.querySelectorAll('td');
        var vals = ['0','0','0','0','0','0','+0','0'];
        for (var k = 2; k < tds.length; k++) {
            tds[k].textContent = vals[k-2] !== undefined ? vals[k-2] : '0';
            tds[k].className   = 'px-4 py-3 text-center text-sm ' +
                (k === tds.length - 1 ? 'font-bold text-right text-indigo-400' : 'text-slate-300');
        }
    }

    function domClearRow(row) {
        var slot = (row.dataset.groupSlot || '').split('-')[1];
        var td   = row.querySelector('[data-slot-name]') || row.querySelectorAll('td')[1];
        row.dataset.teamName = '';
        row.dataset.teamId   = '';
        td.innerHTML = '<p class="text-sm font-medium text-slate-600 italic">Slot ' + slot + '</p>';
        var tds = row.querySelectorAll('td');
        for (var k = 2; k < tds.length; k++) {
            tds[k].textContent = '-';
            tds[k].className   = 'px-4 py-3 text-center text-sm text-slate-700';
        }
    }

    function esc(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function setStep(n) {
        document.getElementById('swap-step-1').classList.toggle('hidden', n !== 1);
        document.getElementById('swap-step-2').classList.toggle('hidden', n !== 2);
        // step dots
        var d1 = document.getElementById('step-dot-1');
        var d2 = document.getElementById('step-dot-2');
        var l2 = document.getElementById('step-label-2');
        if (n === 1) {
            d1.className = 'w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-bold flex items-center justify-center';
            d2.className = 'w-5 h-5 rounded-full bg-slate-700 text-slate-400 text-[10px] font-bold flex items-center justify-center';
            l2.className = 'text-xs text-slate-600';
        } else {
            d1.className = 'w-5 h-5 rounded-full bg-green-600 text-white text-[10px] font-bold flex items-center justify-center';
            d1.textContent = '✓';
            d2.className = 'w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-bold flex items-center justify-center';
            l2.className = 'text-xs text-white font-semibold';
        }
    }

    function resetModal() {
        _swapTargetGroup = null; _swapPartnerRow = null;
        _swapPartnerName = ''; _swapPartnerId = ''; _swapIsFull = false;
        document.getElementById('btn-swap-confirm').disabled = true;
        document.getElementById('swap-summary').classList.add('hidden');
        document.getElementById('swap-feedback').classList.add('hidden');
        // reset step-dot-1 text
        var d1 = document.getElementById('step-dot-1');
        if (d1) d1.textContent = '1';
    }

    /* ── Buka modal ────────────────────────────────────────────────────── */
    window.openSwapModal = function(row) {
        var teamName  = row.dataset.teamName  || '';
        var teamId    = row.dataset.teamId    || '';
        var groupName = row.dataset.groupName || (row.dataset.groupSlot || '').split('-')[0];
        if (!teamName.trim()) return;

        _swapSourceRow   = row;
        _swapSourceGroup = groupName;
        _swapTeamName    = teamName;
        _swapTeamId      = teamId;

        resetModal();
        setStep(1);

        document.getElementById('swap-team-name').textContent    = teamName;
        document.getElementById('swap-current-group').textContent = '📌 Grup ' + groupName + ' (saat ini)';

        // Render tombol grup
        var container = document.getElementById('swap-group-buttons');
        container.innerHTML = '';
        GROUP_LETTERS_SWAP.forEach(function(g) {
            var isCurrent = (g === groupName);
            var count     = getTeamsInGroup(g).length;
            var isFull    = count >= MAX_PER_GROUP;
            var btn       = document.createElement('button');
            btn.type      = 'button';
            btn.dataset.group = g;

            // Badge jumlah
            var badge = '<span class="block text-[9px] mt-0.5 opacity-70">' + count + '/' + MAX_PER_GROUP + '</span>';

            if (isCurrent) {
                btn.innerHTML = 'Grup ' + g + badge;
                btn.className = 'py-2 px-1 rounded-lg text-xs font-bold bg-indigo-900/50 border-2 border-indigo-500 text-indigo-400 cursor-not-allowed opacity-60';
                btn.disabled  = true;
                btn.title     = 'Grup saat ini';
            } else if (isFull) {
                btn.innerHTML = 'Grup ' + g + badge;
                btn.className = 'py-2 px-1 rounded-lg text-xs font-bold bg-amber-900/30 border border-amber-500/40 text-amber-300 hover:bg-amber-800/50 hover:border-amber-400 transition-colors cursor-pointer';
                btn.title     = 'Grup penuh — pilih tim yang ditukar';
                btn.onclick   = function() { selectTargetGroup(g, true, btn); };
            } else {
                btn.innerHTML = 'Grup ' + g + badge;
                btn.className = 'py-2 px-1 rounded-lg text-xs font-bold bg-slate-800 border border-slate-700 text-slate-300 hover:bg-indigo-900/40 hover:border-indigo-500 hover:text-white transition-colors cursor-pointer';
                btn.title     = 'Tersedia — langsung pindah';
                btn.onclick   = function() { selectTargetGroup(g, false, btn); };
            }
            container.appendChild(btn);
        });

        document.getElementById('swap-modal').classList.remove('hidden');
    };

    /* ── Step 1: pilih grup ─────────────────────────────────────────────── */
    function selectTargetGroup(g, isFull, btn) {
        _swapTargetGroup = g;
        _swapIsFull      = isFull;
        _swapPartnerRow  = null;
        _swapPartnerName = '';
        _swapPartnerId   = '';

        // Highlight tombol grup
        document.querySelectorAll('#swap-group-buttons button').forEach(function(b) {
            if (!b.disabled) {
                var cnt  = getTeamsInGroup(b.dataset.group || '').length;
                var full = cnt >= MAX_PER_GROUP;
                b.className = full
                    ? 'py-2 px-1 rounded-lg text-xs font-bold bg-amber-900/30 border border-amber-500/40 text-amber-300 hover:bg-amber-800/50 hover:border-amber-400 transition-colors cursor-pointer'
                    : 'py-2 px-1 rounded-lg text-xs font-bold bg-slate-800 border border-slate-700 text-slate-300 hover:bg-indigo-900/40 hover:border-indigo-500 hover:text-white transition-colors cursor-pointer';
            }
        });
        btn.className = 'py-2 px-1 rounded-lg text-xs font-bold bg-indigo-600 border-2 border-indigo-400 text-white ring-2 ring-indigo-300/50 cursor-pointer';

        if (isFull) {
            // Lanjut ke step 2
            buildPartnerList(g);
            setStep(2);
            document.getElementById('btn-swap-confirm').disabled = true;
            document.getElementById('swap-summary').classList.add('hidden');
        } else {
            // Langsung konfirmasi — tidak perlu step 2
            setStep(1);
            document.getElementById('swap-summary').classList.remove('hidden');
            document.getElementById('swap-summary-text').innerHTML =
                '📦 <strong class="text-white">' + esc(_swapTeamName) + '</strong> akan dipindah ke <strong class="text-indigo-400">Grup ' + g + '</strong>.';
            document.getElementById('btn-swap-confirm').disabled = false;
        }
    }

    /* ── Step 2: pilih tim yang ditukar ─────────────────────────────────── */
    function buildPartnerList(g) {
        var heading = document.getElementById('swap-step2-heading');
        heading.textContent = 'Tim di Grup ' + g;

        var list = document.getElementById('swap-partner-list');
        list.innerHTML = '';

        var teams = getTeamsInGroup(g);
        teams.forEach(function(t) {
            var card = document.createElement('button');
            card.type = 'button';
            card.className = 'w-full flex items-center justify-between px-3 py-2.5 rounded-xl bg-slate-800 border border-slate-700 hover:bg-indigo-900/30 hover:border-indigo-500 transition-colors cursor-pointer text-left group';
            card.innerHTML =
                '<span class="text-sm font-semibold text-white">' + esc(t.name) + '</span>' +
                '<span class="text-xs text-slate-500 group-hover:text-indigo-400 transition-colors">Pilih ⇄</span>';
            card.onclick = function() { selectPartner(t, card, g); };
            list.appendChild(card);
        });
    }

    function selectPartner(t, card, g) {
        _swapPartnerRow  = t.row;
        _swapPartnerName = t.name;
        _swapPartnerId   = t.id;

        // Highlight card terpilih
        document.querySelectorAll('#swap-partner-list button').forEach(function(b) {
            b.className = 'w-full flex items-center justify-between px-3 py-2.5 rounded-xl bg-slate-800 border border-slate-700 hover:bg-indigo-900/30 hover:border-indigo-500 transition-colors cursor-pointer text-left group';
        });
        card.className = 'w-full flex items-center justify-between px-3 py-2.5 rounded-xl bg-indigo-900/50 border-2 border-indigo-500 transition-colors cursor-pointer text-left';
        card.innerHTML =
            '<span class="text-sm font-bold text-white">' + esc(t.name) + '</span>' +
            '<span class="text-xs text-indigo-400 font-bold">✓ Dipilih</span>';

        // Tampilkan ringkasan
        document.getElementById('swap-summary').classList.remove('hidden');
        document.getElementById('swap-summary-text').innerHTML =
            '⇄ <strong class="text-white">' + esc(_swapTeamName) + '</strong>' +
            ' <span class="text-slate-500">(Grup ' + _swapSourceGroup + ')</span>' +
            ' akan ditukar dengan <strong class="text-amber-300">' + esc(t.name) + '</strong>' +
            ' <span class="text-slate-500">(Grup ' + g + ')</span>.';

        document.getElementById('btn-swap-confirm').disabled = false;
    }

    /* ── Kembali ke step 1 ────────────────────────────────────────────── */
    window.backToStep1 = function() {
        _swapPartnerRow = null; _swapPartnerName = ''; _swapPartnerId = '';
        document.getElementById('btn-swap-confirm').disabled = true;
        document.getElementById('swap-summary').classList.add('hidden');
        var d1 = document.getElementById('step-dot-1');
        if (d1) d1.textContent = '1';
        setStep(1);
    };

    /* ── Tutup modal ──────────────────────────────────────────────────── */
    window.closeSwapModal = function() {
        document.getElementById('swap-modal').classList.add('hidden');
        resetModal();
        _swapSourceRow = null;
    };

    /* ── Konfirmasi & API call ────────────────────────────────────────── */
    window.confirmSwap = function() {
        if (!_swapTargetGroup || !_swapSourceRow) return;
        if (_swapIsFull && !_swapPartnerRow) return; // belum pilih partner

        var btn = document.getElementById('btn-swap-confirm');
        btn.disabled  = true;
        btn.innerHTML = '⏳ Memproses...';

        function patchTeam(id, group, cb) {
            if (!id) { cb(true); return; }
            fetch(MANUAL_URL_SWAP.replace(':id', id), {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': CSRF_SWAP, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ group_label: group })
            })
            .then(function(r) { return r.json(); })
            .then(function(d) { cb(d.success || d.message); })
            .catch(function()  { cb(false); });
        }

        // Pindahkan tim utama ke grup tujuan
        patchTeam(_swapTeamId, _swapTargetGroup, function(ok1) {
            if (!ok1) {
                showSwapFeedback('❌ Gagal memindahkan ' + _swapTeamName, 'error');
                btn.disabled  = false;
                btn.innerHTML = '✅ Konfirmasi Pindah';
                return;
            }

            if (_swapIsFull && _swapPartnerId) {
                // Pindahkan partner ke grup sumber
                patchTeam(_swapPartnerId, _swapSourceGroup, function(ok2) {
                    if (!ok2) {
                        showSwapFeedback('⚠️ ' + _swapTeamName + ' pindah tapi ' + _swapPartnerName + ' gagal. Refresh halaman.', 'error');
                    } else {
                        // Update DOM — tukar posisi
                        domClearRow(_swapSourceRow);
                        domClearRow(_swapPartnerRow);
                        domFillRow(_swapPartnerRow, _swapTeamName, _swapTeamId, true);
                        domFillRow(_swapSourceRow, _swapPartnerName, _swapPartnerId, true);
                        showSwapFeedback('⇄ ' + _swapTeamName + ' ↔ ' + _swapPartnerName + ' berhasil ditukar!', 'success');
                    }
                    btn.disabled  = false;
                    btn.innerHTML = '✅ Konfirmasi Pindah';
                });
            } else {
                // Pindah ke slot kosong
                var emptySlot = findEmptySlot(_swapTargetGroup);
                domClearRow(_swapSourceRow);
                if (emptySlot) domFillRow(emptySlot, _swapTeamName, _swapTeamId, true);
                showSwapFeedback('✅ ' + _swapTeamName + ' dipindah ke Grup ' + _swapTargetGroup, 'success');
                btn.disabled  = false;
                btn.innerHTML = '✅ Konfirmasi Pindah';
            }
        });
    };

    function showSwapFeedback(msg, type) {
        var el = document.getElementById('swap-feedback');
        el.textContent = msg;
        el.className   = 'mt-3 px-3 py-2 rounded-lg text-xs font-semibold text-center ' +
            (type === 'success'
                ? 'bg-green-900/40 border border-green-600/50 text-green-300'
                : 'bg-red-900/40 border border-red-600/50 text-red-300');
        el.classList.remove('hidden');
        setTimeout(function() {
            el.classList.add('hidden');
            if (type === 'success') closeSwapModal();
        }, 2200);
    }
})();
</script>

<style>
.group-row[data-team-name]:not([data-team-name=""]) { cursor: pointer; }
.group-row[data-team-name]:not([data-team-name=""]):hover { background-color: rgba(99,102,241,0.08); }
.group-row[data-team-name]:not([data-team-name=""]):hover [data-slot-name] p::after {
    content: ' ✎'; font-size: 0.65rem; opacity: 0.5; margin-left: 4px;
}

/* Saat terkunci: matikan SEMUA efek hover & interaksi di baris klasemen */
body.draw-locked .group-row,
body.draw-locked .group-row * {
    cursor: default !important;
    pointer-events: none !important;
}
body.draw-locked .group-row:hover {
    background-color: transparent !important;
}
body.draw-locked .group-row [data-slot-name] p::after,
body.draw-locked .group-row:hover [data-slot-name] p::after {
    content: none !important;
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
}
</style>
@endsection
