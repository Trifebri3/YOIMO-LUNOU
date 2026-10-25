<!-- Modal Pengaturan Progres Proyek (Manual / Otomatis) -->
<div id="progressAdjustModal" class="hidden fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm animate-fade-in">
    <div class="bg-white border border-slate-100 rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl transform transition-all">
        <!-- Header Modal -->
        <div class="px-6 py-5 bg-gradient-to-r from-indigo-700 via-indigo-600 to-indigo-800 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-indigo-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                </div>
                <div>
                    <h4 class="text-sm font-black tracking-wide">Atur Progres & Tahapan Proyek</h4>
                    <p class="text-[11px] text-indigo-200 font-medium truncate max-w-[260px] sm:max-w-xs">{{ $project->name }}</p>
                </div>
            </div>
            <button type="button" onclick="closeProgressAdjustModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Form Update Progres -->
        <form method="POST" action="{{ $updateProgressRoute }}" class="p-6 space-y-5">
            @csrf

            <!-- Mode Selector (Pilihan Manual vs Otomatis) -->
            <div>
                <label class="block text-[11px] font-black uppercase text-slate-400 tracking-wider mb-2">Metode Kalkulasi Progres</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="relative flex flex-col p-3.5 bg-slate-50 border border-slate-200 rounded-2xl cursor-pointer hover:border-indigo-300 transition-all group" id="cardModeManual">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-black text-slate-800">Atur Manual</span>
                            <input type="radio" name="mode" value="manual" id="modeRadioManual" 
                                   {{ $project->is_manual_progress ? 'checked' : '' }}
                                   onchange="handleProgressModeChange('manual')"
                                   class="text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                        </div>
                        <p class="text-[10px] text-slate-500 leading-relaxed">Tentukan persentase dan fase proyek secara bebas tanpa terikat tugas.</p>
                    </label>

                    <label class="relative flex flex-col p-3.5 bg-slate-50 border border-slate-200 rounded-2xl cursor-pointer hover:border-indigo-300 transition-all group" id="cardModeAuto">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-black text-slate-800">Kalkulasi Otomatis</span>
                            <input type="radio" name="mode" value="auto" id="modeRadioAuto" 
                                   {{ ! $project->is_manual_progress ? 'checked' : '' }}
                                   onchange="handleProgressModeChange('auto')"
                                   class="text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                        </div>
                        <p class="text-[10px] text-slate-500 leading-relaxed">Persentase dihitung otomatis berdasarkan akumulasi tugas tim.</p>
                    </label>
                </div>
            </div>

            <!-- Bagian Konfigurasi Manual (Aktif jika mode manual dipilih) -->
            <div id="manualProgressSettingsSection" class="space-y-4 {{ ! $project->is_manual_progress ? 'opacity-40 pointer-events-none' : '' }}">
                <!-- Slider & Number Input -->
                <div class="bg-indigo-50/50 border border-indigo-100 rounded-2xl p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-[11px] font-black text-indigo-900 uppercase tracking-wider">Persentase Proyek</label>
                        <div class="flex items-center gap-1.5 bg-white border border-indigo-200 px-3 py-1 rounded-xl shadow-2xs">
                            <input type="number" id="progressNumberInput" name="progress_percentage" min="0" max="100" 
                                   value="{{ $project->progress_percentage }}"
                                   oninput="syncProgressFromNumber(this.value)"
                                   class="w-12 text-center text-sm font-black text-indigo-900 border-none outline-hidden p-0 focus:ring-0">
                            <span class="text-xs font-black text-indigo-600">%</span>
                        </div>
                    </div>

                    <!-- Range Slider -->
                    <input type="range" id="progressRangeInput" min="0" max="100" 
                           value="{{ $project->progress_percentage }}"
                           oninput="syncProgressFromRange(this.value)"
                           class="w-full h-2 bg-indigo-200 rounded-lg appearance-none cursor-pointer accent-indigo-600">

                    <!-- Presets Cepat -->
                    <div class="flex items-center justify-between gap-1.5 pt-1">
                        @foreach([0, 25, 50, 75, 100] as $preset)
                            <button type="button" onclick="applyProgressPreset({{ $preset }})" 
                                    class="flex-1 py-1 px-1 bg-white hover:bg-indigo-600 hover:text-white border border-indigo-100 rounded-lg text-[10px] font-bold text-slate-600 transition-all text-center cursor-pointer shadow-2xs">
                                {{ $preset }}%
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Pemilihan Tahapan Proyek -->
                <div>
                    <label class="block text-[11px] font-black uppercase text-slate-500 tracking-wider mb-1.5">Tahapan / Fase Proyek</label>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-1.5">
                        @foreach(['Planning', 'Development', 'Review', 'Revision', 'Launch'] as $stg)
                            <label class="p-2 border rounded-xl text-center cursor-pointer transition-all flex flex-col items-center justify-center text-xs font-bold"
                                   id="labelStage_{{ $stg }}">
                                <input type="radio" name="current_stage" value="{{ $stg }}" 
                                       {{ $project->current_stage === $stg ? 'checked' : '' }}
                                       onchange="updateStageActiveStyle('{{ $stg }}')"
                                       class="sr-only">
                                <span class="text-[10px] uppercase font-black">{{ $stg }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1.5">* Tip: Memilih persentase akan menyarankan tahapan yang sesuai secara otomatis.</p>
                </div>
            </div>

            <!-- Info Box Mode Otomatis -->
            <div id="autoProgressInfoBox" class="p-4 bg-slate-50 border border-slate-200 rounded-2xl text-xs space-y-1 {{ $project->is_manual_progress ? 'hidden' : '' }}">
                <div class="flex items-center gap-2 text-indigo-700 font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Kalkulasi Otomatis Berdasarkan Tugas</span>
                </div>
                <p class="text-slate-500 leading-relaxed text-[11px]">
                    Sistem akan menghitung kemajuan proyek secara otomatis dari rasio penyelesaian setiap tugas tim pada Papan Tugas. Progres akan terus terbarui secara real-time saat rekan tim menyelesaikan tugas.
                </p>
            </div>

            <!-- Tombol Aksi -->
            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeProgressAdjustModal()" 
                        class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-all cursor-pointer">
                    Batal
                </button>
                <button type="submit" 
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-xs font-black rounded-xl transition-all shadow-md flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Simpan Pengaturan Progres</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openProgressAdjustModal() {
        const modal = document.getElementById('progressAdjustModal');
        if (modal) {
            modal.classList.remove('hidden');
            const currentMode = document.querySelector('input[name="mode"]:checked')?.value || 'manual';
            handleProgressModeChange(currentMode);
            const currentStage = document.querySelector('input[name="current_stage"]:checked')?.value || '{{ $project->current_stage }}';
            updateStageActiveStyle(currentStage);
        }
    }

    function closeProgressAdjustModal() {
        const modal = document.getElementById('progressAdjustModal');
        if (modal) modal.classList.add('hidden');
    }

    function handleProgressModeChange(mode) {
        const manualSec = document.getElementById('manualProgressSettingsSection');
        const autoBox = document.getElementById('autoProgressInfoBox');
        const cardManual = document.getElementById('cardModeManual');
        const cardAuto = document.getElementById('cardModeAuto');

        if (mode === 'manual') {
            manualSec.classList.remove('opacity-40', 'pointer-events-none');
            autoBox.classList.add('hidden');
            cardManual.classList.add('border-indigo-600', 'bg-indigo-50/50', 'ring-2', 'ring-indigo-100');
            cardAuto.classList.remove('border-indigo-600', 'bg-indigo-50/50', 'ring-2', 'ring-indigo-100');
        } else {
            manualSec.classList.add('opacity-40', 'pointer-events-none');
            autoBox.classList.remove('hidden');
            cardAuto.classList.add('border-indigo-600', 'bg-indigo-50/50', 'ring-2', 'ring-indigo-100');
            cardManual.classList.remove('border-indigo-600', 'bg-indigo-50/50', 'ring-2', 'ring-indigo-100');
        }
    }

    function syncProgressFromRange(val) {
        val = Math.min(100, Math.max(0, parseInt(val) || 0));
        document.getElementById('progressNumberInput').value = val;
        suggestStageByProgress(val);
    }

    function syncProgressFromNumber(val) {
        val = Math.min(100, Math.max(0, parseInt(val) || 0));
        document.getElementById('progressRangeInput').value = val;
        suggestStageByProgress(val);
    }

    function applyProgressPreset(val) {
        document.getElementById('progressRangeInput').value = val;
        document.getElementById('progressNumberInput').value = val;
        suggestStageByProgress(val);
    }

    function suggestStageByProgress(val) {
        let suggestedStage = 'Planning';
        if (val === 0) {
            suggestedStage = 'Planning';
        } else if (val < 70) {
            suggestedStage = 'Development';
        } else if (val < 90) {
            suggestedStage = 'Review';
        } else if (val < 100) {
            suggestedStage = 'Revision';
        } else {
            suggestedStage = 'Launch';
        }

        const stageInput = document.querySelector(`input[name="current_stage"][value="${suggestedStage}"]`);
        if (stageInput) {
            stageInput.checked = true;
            updateStageActiveStyle(suggestedStage);
        }
    }

    function updateStageActiveStyle(selectedStage) {
        const stages = ['Planning', 'Development', 'Review', 'Revision', 'Launch'];
        stages.forEach(stg => {
            const el = document.getElementById(`labelStage_${stg}`);
            if (!el) return;
            if (stg === selectedStage) {
                el.className = 'p-2 border rounded-xl text-center cursor-pointer transition-all flex flex-col items-center justify-center text-xs font-bold bg-indigo-600 border-indigo-600 text-white shadow-sm';
            } else {
                el.className = 'p-2 border border-slate-200 rounded-xl text-center cursor-pointer transition-all flex flex-col items-center justify-center text-xs font-bold bg-white text-slate-600 hover:bg-slate-50';
            }
        });
    }

    // Inisialisasi tampilan saat halaman dimuat
    document.addEventListener('DOMContentLoaded', () => {
        const initialMode = "{{ $project->is_manual_progress ? 'manual' : 'auto' }}";
        handleProgressModeChange(initialMode);
        updateStageActiveStyle("{{ $project->current_stage }}");
    });
</script>
