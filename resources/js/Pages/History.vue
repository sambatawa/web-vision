<script setup>
import {
    AlertTriangle,
    CheckCircle2,
    Eye,
    FileJson,
    RefreshCw,
    Package,
} from 'lucide-vue-next';
import InspectionLayout from '../Layouts/InspectionLayout.vue';
import { useHistory } from '../composables/useHistory';
import InspectionTrendChart from '../Components/History/InspectionTrendChart.vue';
import CartonDetailModal from '../Components/Modals/CartonDetailModal.vue';

const {
    detailCarton,
    filteredHistory,
    dailyPassStats,
    summaryStats,
    openCartonDetail,
    closeCartonDetail,
    inspectInDashboard,
    viewRecordJson,
    reloadJsonData,
} = useHistory();
</script>

<template>
    <InspectionLayout title="Riwayat">
        <div
            class="custom-scrollbar flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto pr-1 lg:gap-5"
        >
            <!-- Top Per-Carton Summary KPI Strip -->
            <div class="iv-fade-up grid shrink-0 grid-cols-1 gap-4 sm:grid-cols-3 lg:gap-5">
                <div
                    class="flex items-center justify-between rounded-[24px] bg-white px-6 py-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] transition duration-200 hover:-translate-y-0.5"
                >
                    <div>
                        <p class="text-xs font-medium text-[#8C93A0]">Total Kardus Diinspeksi</p>
                        <p class="mt-1 text-2xl font-bold text-[#111827]">
                            {{ summaryStats.totalCartons }}
                            <span class="text-xs font-medium text-[#8C93A0]">kardus</span>
                        </p>
                    </div>
                    <div
                        class="flex h-11 w-11 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700"
                    >
                        <Package :size="20" />
                    </div>
                </div>

                <div
                    class="flex items-center justify-between rounded-[24px] bg-white px-6 py-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] transition duration-200 hover:-translate-y-0.5"
                >
                    <div>
                        <p class="text-xs font-medium text-[#8C93A0]">
                            Kardus PASS ({{ summaryStats.passRate }}% • Count Only)
                        </p>
                        <p class="mt-1 text-2xl font-bold text-emerald-600">
                            {{ summaryStats.passCartons }}
                            <span class="text-xs font-medium text-emerald-600/80">kardus</span>
                        </p>
                    </div>
                    <div
                        class="flex h-11 w-11 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"
                    >
                        <CheckCircle2 :size="20" />
                    </div>
                </div>

                <div
                    class="flex items-center justify-between rounded-[24px] bg-white px-6 py-4 shadow-[0_1px_2px_rgba(16,24,40,0.03)] transition duration-200 hover:-translate-y-0.5"
                >
                    <div>
                        <p class="text-xs font-medium text-[#8C93A0]">
                            Kardus FAIL (Masuk Riwayat)
                        </p>
                        <p class="mt-1 text-2xl font-bold text-[#FF5A1F]">
                            {{ summaryStats.failCartons }}
                            <span class="text-xs font-medium text-[#FF5A1F]/80">kardus</span>
                        </p>
                    </div>
                    <div
                        class="flex h-11 w-11 items-center justify-center rounded-full bg-[#FFF0EA] text-[#FF5A1F]"
                    >
                        <AlertTriangle :size="20" />
                    </div>
                </div>
            </div>

            <!-- Grafik Inspeksi: Kardus Normal + 4 Jenis Defect dihitung per Station (Full Width) -->
            <InspectionTrendChart
                class="iv-fade-up iv-delay-1"
                :records="filteredHistory"
                :daily-pass-stats="dailyPassStats"
                active-filter-label="Semua FAIL"
            />

            <!-- History Card: Per Kardus FAIL -->
            <section
                class="iv-fade-up iv-delay-2 flex flex-1 flex-col rounded-[26px] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.03)] sm:p-6"
            >
                <div class="flex shrink-0 flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-[#111827]">
                            Riwayat Inspeksi per Kardus (FAIL)
                        </h2>
                        <p class="mt-0.5 text-xs text-[#8C93A0]">
                            Hanya kardus dengan temuan FAIL yang tercatat di riwayat. Kardus PASS
                            hanya menambah counter PASS.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            @click="reloadJsonData"
                            class="flex items-center gap-2 rounded-full bg-[#FF5A1F] px-5 py-2.5 text-xs font-semibold text-white shadow-[0_6px_16px_rgba(255,90,31,0.28)] transition hover:bg-[#EA4D14]"
                        >
                            <RefreshCw :size="14" />
                            <span>Load JSON</span>
                        </button>
                    </div>
                </div>

                <!-- Table of FAIL Cartons -->
                <div class="mt-4 overflow-x-auto rounded-[20px] border border-[#ECEEF2]">
                    <table class="w-full min-w-[860px] border-collapse text-left text-sm">
                        <thead>
                            <tr
                                class="border-b border-[#ECEEF2] bg-[#F5F6F8] text-[11px] font-semibold uppercase tracking-wider text-[#6B7280]"
                            >
                                <th class="w-12 px-4 py-3.5 text-center">No</th>
                                <th class="px-4 py-3.5">ID Kardus</th>
                                <th class="px-4 py-3.5">Produk</th>
                                <th class="px-4 py-3.5">Waktu Inspeksi</th>
                                <th class="px-3 py-3.5 text-center">ST 1</th>
                                <th class="px-3 py-3.5 text-center">ST 2</th>
                                <th class="px-3 py-3.5 text-center">ST 3</th>
                                <th class="px-3 py-3.5 text-center">ST 4</th>
                                <th class="px-4 py-3.5 text-center">Temuan</th>
                                <th class="px-4 py-3.5 text-right">Inferensi</th>
                                <th class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#ECEEF2] bg-white">
                            <tr
                                v-for="(carton, index) in filteredHistory"
                                :key="carton.id"
                                class="transition-colors hover:bg-[#FAFAFB]"
                            >
                                <td
                                    class="px-4 py-3.5 text-center text-xs font-medium text-[#8C93A0]"
                                >
                                    {{ index + 1 }}
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="h-2 w-2 shrink-0 rounded-full bg-[#FF5A1F]" />
                                        <span class="font-mono text-xs font-bold text-[#111827]">
                                            {{ carton.id }}
                                        </span>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 font-semibold text-[#111827]">
                                    {{ carton.product }}
                                </td>

                                <td class="px-4 py-3.5 text-xs text-[#6B7280]">
                                    <p class="font-medium text-slate-700">{{ carton.date_label }}</p>
                                    <p class="text-[11px] text-[#8C93A0]">{{ carton.timestamp }}</p>
                                </td>

                                <td
                                    v-for="stNo in [1, 2, 3, 4]"
                                    :key="`${carton.id}-col-st-${stNo}`"
                                    class="px-3 py-3.5 text-center"
                                >
                                    <span
                                        :class="[
                                            'inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                                            carton[`station_${stNo}`] === 'FAIL'
                                                ? 'bg-[#FFF0EA] text-[#FF5A1F]'
                                                : 'bg-emerald-50 text-emerald-700',
                                        ]"
                                    >
                                        {{ carton[`station_${stNo}`] }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    <span
                                        class="inline-flex rounded-full bg-[#FFF0EA] px-2.5 py-0.5 text-xs font-semibold text-[#FF5A1F]"
                                    >
                                        {{ carton.defects.length }} FAIL
                                    </span>
                                </td>

                                <td
                                    class="px-4 py-3.5 text-right font-mono text-xs font-medium text-slate-600"
                                >
                                    {{ carton.inference_ms }} ms
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        <button
                                            @click="openCartonDetail(carton)"
                                            class="flex items-center gap-1.5 rounded-full bg-[#F5F6F8] px-3.5 py-1.5 text-xs font-semibold text-[#111827] transition hover:bg-[#111827] hover:text-white"
                                        >
                                            <Eye :size="14" />
                                            <span>Lihat</span>
                                        </button>

                                        <button
                                            @click="viewRecordJson(carton)"
                                            title="View JSON"
                                            class="flex h-8 w-8 items-center justify-center rounded-full bg-[#F5F6F8] text-slate-700 transition hover:bg-slate-200"
                                        >
                                            <FileJson :size="14" />
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="filteredHistory.length === 0">
                                <td
                                    colspan="11"
                                    class="px-4 py-12 text-center text-xs text-[#8C93A0]"
                                >
                                    Tidak ada data kardus FAIL yang cocok dengan filter atau
                                    pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Modal Detail Kardus FAIL -->
            <CartonDetailModal
                :carton="detailCarton"
                @close="closeCartonDetail"
                @open-dashboard="inspectInDashboard"
                @open-json="viewRecordJson"
            />
        </div>
    </InspectionLayout>
</template>
