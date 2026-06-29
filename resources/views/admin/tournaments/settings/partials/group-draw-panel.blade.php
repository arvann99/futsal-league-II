{{--
    Partial: Sistem Undian Grup (Animasi Satu-per-Satu)
    
    Variabel yang dibutuhkan dari parent:
      $teams         : Collection TournamentTeam (id, name, group_label)
      $groupLabels   : array label grup ['A','B','C',...]
    
    Cara kerja:
    1. Tekan "Mulai Undian" → animasi spinning muncul, tim terundi satu per satu
    2. Setiap tim yang keluar → slot di standing langsung terisi (live update via JS event)
    3. Setelah semua tim terundi → tampil "Undian Selesai", halaman auto-reload 3 detik
--}}

@php
    // $teams dari controller sudah berupa Collection of array ['id','name','group_label']
    $teamsForDraw = $teams->map(fn($t) => [
        'id'          => $t['id'],
        'name'        => $t['name'],
        'group_label' => $t['group_label'],
    ])->values()->toArray();

    $isDone = collect($teamsForDraw)->every(fn($t) => !empty($t['group_label']));
@endphp

{{-- Info jumlah tim --}}
<p class="text-sm text-slate-300 mb-4">
    <span class="font-semibold text-white">{{ count($teamsForDraw) }} tim</span>
    akan diacak dan dibagikan ke
    <span class="font-semibold text-white">{{ count($groupLabels) }} grup</span>
    ({{ count($groupLabels) > 0 ? ceil(count($teamsForDraw) / count($groupLabels)) : 0 }} tim per grup).
</p>

@if($isDone)
    {{-- Status: undian sudah selesai --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3 px-4 py-3 bg-green-900/30 border border-green-600/40 rounded-xl text-green-300 text-sm font-semibold">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            Undian Selesai!
        </div>
        <button type="button"
                id="btn-mulai-undian"
                onclick="startGroupDraw()"
                class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl transition">
            🔄 Undian Ulang
        </button>
    </div>

    {{-- Peringatan undian ulang --}}
    <p class="mt-2 text-xs text-amber-400">
        ⚠ Hasil undian akan menimpa penempatan grup saat ini. Jadwal grup akan diperbarui.
        Muat ulang halaman untuk melihat klasemen terbaru.
    </p>
@else
    {{-- Status: belum ada undian --}}
    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-400 italic">Belum ada undian. Tekan tombol untuk memulai.</p>
        <button type="button"
                id="btn-mulai-undian"
                onclick="startGroupDraw()"
                class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl transition">
            🎲 Mulai Undian
        </button>
    </div>
@endif

{{-- Area animasi undian (tersembunyi sampai undian dimulai) --}}
<div id="draw-animation-area" class="hidden mt-5">
    {{-- Spinner nama tim yang sedang diacak --}}
    <div class="flex flex-col items-center gap-3 mb-5">
        <p class="text-xs text-slate-400 uppercase tracking-wider">Mengundi tim...</p>
        <div id="draw-spinner" class="relative h-16 w-64 overflow-hidden rounded-xl border border-indigo-500/50 bg-slate-800">
            <div id="draw-spinner-inner" class="absolute w-full flex flex-col items-center justify-center transition-none">
                {{-- Diisi JS --}}
            </div>
        </div>
        <div id="draw-result-badge" class="hidden px-4 py-2 rounded-lg text-sm font-bold text-white bg-indigo-600 shadow-lg shadow-indigo-900/50 animate-bounce">
            {{-- "Tim X → Grup A" --}}
        </div>
    </div>

    {{-- Log undian satu per satu --}}
    <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1" id="draw-log">
        {{-- Entry diisi JS --}}
    </div>
</div>

{{-- Overlay progress bar --}}
<div id="draw-progress-wrap" class="hidden mt-4">
    <div class="flex items-center justify-between text-xs text-slate-400 mb-1">
        <span>Progres Undian</span>
        <span id="draw-progress-text">0 / {{ count($teamsForDraw) }}</span>
    </div>
    <div class="h-2 bg-slate-700 rounded-full overflow-hidden">
        <div id="draw-progress-bar" class="h-full bg-indigo-500 rounded-full transition-all duration-500" style="width:0%"></div>
    </div>
</div>

<script>
(function () {
    // Data dari PHP
    const ALL_TEAMS     = @json($teamsForDraw);
    const GROUP_LABELS  = @json($groupLabels);
    const DRAW_URL      = "{{ route('tournaments.performGroupDraw', $tournament) }}";
    const CSRF          = "{{ csrf_token() }}";
    const TOTAL_TEAMS   = ALL_TEAMS.length;

    // Waktu (ms) antar langkah animasi
    const SPIN_DURATION  = 900;   // durasi spinning per tim
    const REVEAL_PAUSE   = 700;   // jeda setelah nama terungkap sebelum tim berikutnya
    const FINAL_RELOAD   = 3000;  // jeda sebelum reload setelah semua selesai

    // ── Elemen DOM ──────────────────────────────────────────────────────────────
    const animArea       = document.getElementById('draw-animation-area');
    const spinnerInner   = document.getElementById('draw-spinner-inner');
    const resultBadge    = document.getElementById('draw-result-badge');
    const drawLog        = document.getElementById('draw-log');
    const progressWrap   = document.getElementById('draw-progress-wrap');
    const progressBar    = document.getElementById('draw-progress-bar');
    const progressText   = document.getElementById('draw-progress-text');
    const btnStart       = document.getElementById('btn-mulai-undian');

    // ── Fungsi Utama ─────────────────────────────────────────────────────────────
    window.startGroupDraw = async function () {
        if (!confirm('Mulai undian grup? Penempatan saat ini akan diganti.')) return;

        // Disable tombol + tampilkan area animasi
        btnStart.disabled = true;
        btnStart.textContent = '⏳ Mengundi...';
        animArea.classList.remove('hidden');
        progressWrap.classList.remove('hidden');
        drawLog.innerHTML = '';
        resultBadge.classList.add('hidden');

        // ── 1. Panggil API performGroupDraw ──────────────────────────────────────
        let assignments;
        try {
            const resp = await fetch(DRAW_URL, {
                method : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN' : CSRF,
                    'Accept'       : 'application/json',
                },
                body: JSON.stringify({}),
            });
            const data = await resp.json();

            if (!data.success) {
                alert('Gagal: ' + (data.message ?? 'Error tidak diketahui'));
                resetButton();
                return;
            }
            assignments = data.assignments; // { A: ['Tim X', 'Tim Y'], B: [...], ... }
        } catch (err) {
            alert('Koneksi error: ' + err.message);
            resetButton();
            return;
        }

        // ── 2. Reset standing di halaman agar kosong dulu ─────────────────────
        document.dispatchEvent(new CustomEvent('draw:reset'));

        // ── 3. Bangun antrian undian: acak urutan tim dari hasil server ────────
        //    Kita flatten assignments → array [{name, group}] dalam urutan acak
        const queue = [];
        GROUP_LABELS.forEach(g => {
            (assignments[g] || []).forEach(name => queue.push({ name, group: g }));
        });
        // Acak urutan tampilan (server sudah acak penempatan, ini untuk dramatis)
        shuffleArray(queue);

        // ── 4. Animasi satu per satu ────────────────────────────────────────────
        for (let i = 0; i < queue.length; i++) {
            const entry = queue[i];

            // Spinning: tampilkan nama-nama acak berputar
            await spinNames(SPIN_DURATION, entry.name, ALL_TEAMS.map(t => t.name));

            // Reveal: tampilkan badge "Tim X → Grup Y"
            resultBadge.textContent = `${entry.name} → Grup ${entry.group}`;
            resultBadge.classList.remove('hidden');

            // Update standing langsung
            document.dispatchEvent(new CustomEvent('draw:placed', {
                detail: { teamName: entry.name, groupLabel: entry.group }
            }));

            // Log entry
            addLogEntry(entry.name, entry.group, i + 1);

            // Update progress
            const pct = Math.round(((i + 1) / queue.length) * 100);
            progressBar.style.width = pct + '%';
            progressText.textContent = `${i + 1} / ${queue.length}`;

            // Jeda sebelum tim berikutnya
            await sleep(REVEAL_PAUSE);
            resultBadge.classList.add('hidden');
        }

        // ── 5. Selesai ───────────────────────────────────────────────────────────
        spinnerInner.innerHTML = `<span class="text-green-400 font-bold text-sm py-5 block text-center">✅ Undian Selesai!</span>`;
        btnStart.textContent   = '✅ Undian Selesai!';

        // Reload otomatis
        setTimeout(() => location.reload(), FINAL_RELOAD);
    };

    // ── Helpers ──────────────────────────────────────────────────────────────────

    /** Animasi spinner: tampilkan nama acak berganti cepat lalu berhenti di target */
    function spinNames(duration, finalName, allNames) {
        return new Promise(resolve => {
            const FRAME_MS = 80;
            const frames   = Math.floor(duration / FRAME_MS);
            let   frame    = 0;

            const interval = setInterval(() => {
                frame++;
                const isLast = frame >= frames;
                const name   = isLast ? finalName : allNames[Math.floor(Math.random() * allNames.length)];
                spinnerInner.innerHTML = `
                    <div class="w-full h-16 flex items-center justify-center px-3">
                        <span class="text-white font-bold text-base text-center truncate ${isLast ? 'text-indigo-300' : ''}">${escHtml(name)}</span>
                    </div>`;
                if (isLast) {
                    clearInterval(interval);
                    resolve();
                }
            }, FRAME_MS);
        });
    }

    /** Tambah entry ke log */
    function addLogEntry(name, group, index) {
        const colors = {
            A: 'bg-indigo-900/40 border-indigo-500/50 text-indigo-300',
            B: 'bg-purple-900/40 border-purple-500/50 text-purple-300',
            C: 'bg-sky-900/40 border-sky-500/50 text-sky-300',
            D: 'bg-emerald-900/40 border-emerald-500/50 text-emerald-300',
            E: 'bg-amber-900/40 border-amber-500/50 text-amber-300',
            F: 'bg-rose-900/40 border-rose-500/50 text-rose-300',
            G: 'bg-cyan-900/40 border-cyan-500/50 text-cyan-300',
            H: 'bg-pink-900/40 border-pink-500/50 text-pink-300',
        };
        const cls = colors[group] ?? 'bg-slate-800/50 border-slate-600 text-slate-300';
        const el  = document.createElement('div');
        el.className = `flex items-center justify-between px-3 py-1.5 rounded-lg border text-xs font-medium ${cls} animate-fadeIn`;
        el.innerHTML = `
            <span class="text-slate-400">#${index}</span>
            <span class="truncate mx-2">${escHtml(name)}</span>
            <span class="font-bold shrink-0">Grup ${escHtml(group)}</span>`;
        drawLog.appendChild(el);
        drawLog.scrollTop = drawLog.scrollHeight;
    }

    function resetButton() {
        btnStart.disabled    = false;
        btnStart.textContent = '🎲 Mulai Undian';
    }

    function sleep(ms) { return new Promise(r => setTimeout(r, ms)); }

    function shuffleArray(arr) {
        for (let i = arr.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [arr[i], arr[j]] = [arr[j], arr[i]];
        }
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();
</script>

<style>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(4px); }
    to   { opacity: 1; transform: translateY(0); }
}
.animate-fadeIn { animation: fadeIn 0.25s ease forwards; }
</style>
