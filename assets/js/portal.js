/**
 * PORTAL DDA 2027 - Shared Client-Side Data & Renderer
 * Berjalan penuh di static hosting (Netlify) maupun Apache/XAMPP/Docker tanpa database.
 * Sumber data: config/drive_links.json + (/.netlify/functions/check-drive | api/check-drive.php)
 */

(function () {
    const basePath = document.body.getAttribute('data-base-path') || '';
    const pageType = document.body.getAttribute('data-page') || 'beranda';

    let portalConfig = null;
    let liveResources = { folders: {}, sheets: {} };
    let doughnutChartInstance = null;
    let sectorChartInstance = null;

    const STATUS_UPLOAD_LIST = [
        'Belum Mengirim',
        'Sudah Mengirim',
        'Dalam Pemeriksaan',
        'Perlu Perbaikan',
        'Lengkap',
    ];

    function esc(val) {
        const div = document.createElement('div');
        div.textContent = val == null ? '' : String(val);
        return div.innerHTML;
    }

    function safeUrl(url) {
        const u = String(url || '').trim();
        if (!u) return '';
        try {
            const parsed = new URL(u);
            if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
                return u;
            }
        } catch {
            return '';
        }
        return '';
    }

    function extractFolderId(url) {
        const u = String(url || '').trim();
        if (!u || !/drive\.google\.com/i.test(u)) return '';
        const m1 = u.match(/drive\.google\.com\/(?:drive\/(?:u\/\d+\/)?)?folders\/([A-Za-z0-9_-]{10,})/i);
        if (m1) return m1[1];
        const m2 = u.match(/[?&]id=([A-Za-z0-9_-]{10,})/i);
        return m2 ? m2[1] : '';
    }

    function extractSheetId(url) {
        const u = String(url || '').trim();
        if (!u || !/docs\.google\.com\/spreadsheets/i.test(u)) return '';
        const m = u.match(/docs\.google\.com\/spreadsheets\/d\/([A-Za-z0-9_-]{10,})/i);
        return m ? m[1] : '';
    }

    function resolveDriveLink(specificUrl) {
        const spec = safeUrl(specificUrl);
        if (spec) {
            return { url: spec, isSpecific: true, isFallback: false, available: true };
        }
        const root = safeUrl(portalConfig?.root_drive_url);
        if (portalConfig?.use_root_fallback !== false && root) {
            return { url: root, isSpecific: false, isFallback: true, available: true };
        }
        return { url: '', isSpecific: false, isFallback: false, available: false };
    }

    function resolveSpreadsheetLink(specificUrl) {
        const spec = safeUrl(specificUrl);
        if (spec) {
            return { url: spec, isSpecific: true, isFallback: false, available: true };
        }
        const rootSp = safeUrl(portalConfig?.root_spreadsheet_url);
        if (rootSp) {
            return { url: rootSp, isSpecific: false, isFallback: true, available: true };
        }
        return { url: '', isSpecific: false, isFallback: false, available: false };
    }

    function statusBadgeClass(status) {
        switch (status) {
            case 'Lengkap':
                return 'badge-emerald';
            case 'Sudah Mengirim':
            case 'Sudah Diupload':
                return 'badge-blue';
            case 'Dalam Pemeriksaan':
                return 'badge-amber';
            case 'Perlu Perbaikan':
                return 'badge-rose';
            default:
                return 'badge-slate';
        }
    }

    function statusChartColor(status) {
        switch (status) {
            case 'Belum Mengirim': return '#94A3B8';
            case 'Sudah Mengirim': return '#2563EB';
            case 'Dalam Pemeriksaan': return '#D97706';
            case 'Perlu Perbaikan': return '#E11D48';
            case 'Lengkap': return '#059669';
            default: return '#64748B';
        }
    }

    function formatDateId(dateStr) {
        const s = String(dateStr || '').trim();
        if (!s) return '—';
        if (!/^\d{4}-\d{2}-\d{2}/.test(s)) return s;
        const d = new Date(s);
        if (Number.isNaN(d.getTime())) return s;
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return `${String(d.getDate()).padStart(2, '0')} ${months[d.getMonth()]} ${d.getFullYear()}`;
    }

    function getEnrichedInstansi() {
        const list = Array.isArray(portalConfig?.instansi) ? [...portalConfig.instansi] : [];
        list.sort((a, b) => (Number(a.nomor_urut) || 0) - (Number(b.nomor_urut) || 0));

        const reviewLocked = new Set(['Dalam Pemeriksaan', 'Perlu Perbaikan', 'Lengkap']);

        return list.map((inst) => {
            const driveUrlRaw = safeUrl(inst.drive_url);
            const folderId = extractFolderId(driveUrlRaw);
            const spRaw = safeUrl(inst.spreadsheet_url || inst.drive_data_url);
            const sheetId = extractSheetId(spRaw);

            const manualStatus = inst.status_upload || 'Belum Mengirim';
            const manualCount = Math.max(0, Number(inst.jumlah_dokumen) || 0);
            const manualSurat = inst.status_surat || 'Belum Diupload';
            const manualUpdated = String(inst.terakhir_diperbarui || '').trim();

            let driveSource = 'unconfigured';
            let driveAccessible = false;
            let driveFiles = [];
            let driveFileCount = 0;
            let driveError = '';
            let latestMod = '';

            const scan = folderId && liveResources.folders ? liveResources.folders[folderId] : null;
            if (folderId && scan) {
                if (scan.accessible) {
                    driveSource = 'live';
                    driveAccessible = true;
                    driveFiles = Array.isArray(scan.files) ? scan.files : [];
                    driveFileCount = Number(scan.file_count ?? driveFiles.length) || 0;
                    latestMod = String(scan.latest_modified || '').trim();
                } else {
                    driveSource = 'restricted';
                    driveError = String(scan.error || '');
                }
            } else if (driveUrlRaw) {
                driveSource = 'restricted';
            }

            const sheetScan = sheetId && liveResources.sheets ? liveResources.sheets[sheetId] : null;
            const sheetConfigured = spRaw !== '';
            const sheetAccessible = Boolean(sheetScan && sheetScan.accessible);
            const sheetRows = sheetAccessible ? (Number(sheetScan.row_count) || 0) : 0;

            const effectiveDokumen = driveSource === 'live' ? driveFileCount : manualCount;
            let effectiveStatus = manualStatus;
            if (!reviewLocked.has(manualStatus) && driveSource === 'live') {
                effectiveStatus = driveFileCount > 0 ? 'Sudah Mengirim' : 'Belum Mengirim';
            }

            let effectiveSurat = manualSurat;
            if (driveSource === 'live' && (!effectiveSurat || effectiveSurat === 'Belum Diupload')) {
                const hasSurat = driveFiles.some((f) => /surat|pengantar/i.test(f.name || ''));
                if (hasSurat) effectiveSurat = 'Sudah Diupload';
            }

            const effectiveUpdated = (driveSource === 'live' && latestMod) ? latestMod : manualUpdated;

            return {
                ...inst,
                drive_url_raw: driveUrlRaw,
                spreadsheet_url_raw: spRaw,
                spreadsheet_configured: sheetConfigured,
                spreadsheet_accessible: sheetAccessible,
                spreadsheet_rows: sheetRows,
                drive_folder_id: folderId,
                drive_source: driveSource,
                drive_accessible: driveAccessible,
                drive_files: driveFiles,
                drive_error: driveError,
                effective_dokumen: effectiveDokumen,
                effective_status: effectiveStatus,
                effective_surat: effectiveSurat,
                effective_updated: effectiveUpdated,
            };
        });
    }

    function computeSummary(instansiList) {
        const statusCounts = {};
        STATUS_UPLOAD_LIST.forEach((s) => { statusCounts[s] = 0; });

        let sudahSurat = 0;
        let sudahSpreadsheet = 0;
        let totalDokumen = 0;
        let perluPerbaikan = 0;
        let folderTerbaca = 0;
        let folderKhusus = 0;

        instansiList.forEach((inst) => {
            const st = Object.prototype.hasOwnProperty.call(statusCounts, inst.effective_status)
                ? inst.effective_status
                : 'Belum Mengirim';
            statusCounts[st]++;

            if (inst.effective_surat && inst.effective_surat !== 'Belum Diupload') {
                sudahSurat++;
            }
            if (inst.spreadsheet_configured) {
                sudahSpreadsheet++;
            }
            totalDokumen += Math.max(0, Number(inst.effective_dokumen) || 0);
            if (st === 'Perlu Perbaikan' || inst.effective_surat === 'Perlu Perbaikan') {
                perluPerbaikan++;
            }
            if (inst.drive_source === 'live') folderTerbaca++;
            if (inst.drive_url_raw) folderKhusus++;
        });

        const totalInstansi = instansiList.length;
        const belumMengirim = statusCounts['Belum Mengirim'];
        const sudahMengirim = Math.max(0, totalInstansi - belumMengirim);
        const persenTerkirim = totalInstansi > 0 ? Math.round((sudahMengirim / totalInstansi) * 1000) / 10 : 0;
        const persenLengkap = totalInstansi > 0 ? Math.round((statusCounts['Lengkap'] / totalInstansi) * 1000) / 10 : 0;

        return {
            total_instansi: totalInstansi,
            sudah_mengirim: sudahMengirim,
            belum_mengirim: belumMengirim,
            sudah_surat: sudahSurat,
            sudah_spreadsheet: sudahSpreadsheet,
            total_dokumen: totalDokumen,
            perlu_perbaikan: perluPerbaikan,
            folder_terbaca: folderTerbaca,
            folder_khusus: folderKhusus,
            status_counts: statusCounts,
            persen_terkirim: persenTerkirim,
            persen_lengkap: persenLengkap,
        };
    }

    function getSectors(instansiList) {
        const seen = new Set();
        const out = [];
        instansiList.forEach((i) => {
            const s = String(i.sektor || '').trim();
            if (s && !seen.has(s)) {
                seen.add(s);
                out.push(s);
            }
        });
        return out;
    }

    function applyGlobalSettings() {
        const settings = portalConfig?.settings || {};
        document.querySelectorAll('[data-setting]').forEach((el) => {
            const key = el.getAttribute('data-setting');
            if (key && settings[key] !== undefined) {
                el.textContent = settings[key];
                if (el.tagName === 'A' && /^https?:\/\//i.test(settings[key])) {
                    el.setAttribute('href', settings[key]);
                }
            }
        });

        const rootUrl = safeUrl(portalConfig?.root_drive_url);
        document.querySelectorAll('[data-root-drive-link]').forEach((el) => {
            if (rootUrl) {
                el.setAttribute('href', rootUrl);
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });
    }

    function refreshIcons() {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function renderHomePage(instansiList) {
        const summary = computeSummary(instansiList);
        const sectors = getSectors(instansiList);
        const quickLinks = Array.isArray(portalConfig?.quick_drive_links) ? portalConfig.quick_drive_links : [];

        const setTxt = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        setTxt('homeTotalInstansiBadge', `${summary.total_instansi} Instansi`);
        setTxt('homeSudahMengirimBadge', `${summary.sudah_mengirim} Terkirim`);
        setTxt('homePanelSudahMengirim', String(summary.sudah_mengirim));
        setTxt('homePanelTotalInstansi', `/${summary.total_instansi}`);
        setTxt('homePanelPersen', `${summary.persen_terkirim}%`);
        setTxt('homePanelDokumen', `${summary.total_dokumen} File`);
        setTxt('homePanelSpreadsheet', `${summary.sudah_spreadsheet} Terisi`);

        const bar = document.getElementById('homePanelProgressBar');
        if (bar) bar.style.width = `${summary.persen_terkirim}%`;

        setTxt('statTotalInstansi', `${summary.total_instansi} Instansi`);
        setTxt('statSudahMengirim', `${summary.sudah_mengirim} Instansi`);
        setTxt('statTotalDokumen', `${summary.total_dokumen} Berkas`);
        setTxt('statSudahSpreadsheet', `${summary.sudah_spreadsheet} Instansi`);
        setTxt('homeSectorHeadingCount', String(summary.total_instansi));
        setTxt('dockInstansiCount', `${summary.total_instansi} Instansi`);
        setTxt('carouselInstansiShort', `Direktori ${summary.total_instansi} Instansi`);

        const quickWrap = document.getElementById('quickDriveLinksGrid');
        if (quickWrap) {
            quickWrap.innerHTML = quickLinks.map((q) => {
                const resolved = resolveDriveLink(q.drive_url);
                const actionHtml = resolved.available
                    ? `<a href="${esc(resolved.url)}" target="_blank" rel="noopener noreferrer"
                           class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-xs font-semibold transition-colors shadow-sm">
                            <i data-lucide="hard-drive" class="w-3.5 h-3.5"></i>
                            <span>Buka Google Drive</span>
                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        </a>
                        <button type="button" data-copy-text="${esc(resolved.url)}" title="Salin Tautan"
                                class="inline-flex items-center justify-center p-2.5 rounded-xl bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 transition-colors">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                        </button>`
                    : `<button type="button" onclick="showToast('Tautan Google Drive ini belum diisi pada config/drive_links.json.', 'warning')"
                               class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 text-slate-500 text-xs font-semibold cursor-not-allowed">
                            <i data-lucide="link-2-off" class="w-3.5 h-3.5"></i>
                            <span>Tautan Belum Diatur</span>
                        </button>`;

                return `
                    <article class="agency-card p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-50 to-sky-50 border border-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                                    <i data-lucide="${esc(q.ikon || 'folder')}" class="w-6 h-6"></i>
                                </div>
                                <span class="px-2.5 py-1 rounded-full border bg-blue-50 text-blue-700 border-blue-200 text-[11px] font-bold">
                                    ${esc(q.badge || 'Google Drive')}
                                </span>
                            </div>
                            <h3 class="mt-4 font-display font-bold text-lg text-navy-900 leading-snug">${esc(q.judul)}</h3>
                            <p class="mt-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed">${esc(q.deskripsi || '')}</p>
                        </div>
                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center gap-2">
                            ${actionHtml}
                        </div>
                    </article>
                `;
            }).join('');
        }

        const sectorWrap = document.getElementById('homeSectorPills');
        if (sectorWrap) {
            sectorWrap.innerHTML = sectors.map((sec) => `
                <a href="${esc(basePath)}modules/instansi/index.html?sektor=${encodeURIComponent(sec)}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-xs font-semibold transition-colors">
                    <i data-lucide="tag" class="w-3 h-3"></i>
                    <span>${esc(sec)}</span>
                </a>
            `).join('');
        }

        refreshIcons();
    }

    function initInstansiPage(instansiList) {
        const searchInput = document.getElementById('searchInstansi');
        const sektorSelect = document.getElementById('filterSektor');
        const kodeSelect = document.getElementById('filterKode');
        const resetBtn = document.getElementById('resetInstansiFilterBtn');
        const sectorPillsWrap = document.getElementById('instansiSectorPills');
        const gridEl = document.getElementById('instansiGrid');
        const emptyEl = document.getElementById('instansiEmptyState');
        const countBadge = document.getElementById('instansiTotalBadge');

        if (countBadge) countBadge.textContent = `Direktori Instansi Sumber Data (${instansiList.length} Instansi)`;

        const sectors = getSectors(instansiList);
        if (sektorSelect && sektorSelect.options.length <= 1) {
            sectors.forEach((sec) => {
                const opt = document.createElement('option');
                opt.value = sec;
                opt.textContent = sec;
                sektorSelect.appendChild(opt);
            });
        }
        if (kodeSelect && kodeSelect.options.length <= 1) {
            instansiList.forEach((inst) => {
                const opt = document.createElement('option');
                opt.value = inst.kode_instansi;
                opt.textContent = inst.kode_instansi;
                kodeSelect.appendChild(opt);
            });
        }

        const params = new URLSearchParams(window.location.search);
        if (searchInput && params.has('q') && !searchInput.dataset.initialized) {
            searchInput.value = params.get('q') || '';
            searchInput.dataset.initialized = '1';
        }
        if (sektorSelect && params.has('sektor') && !sektorSelect.dataset.initialized) {
            sektorSelect.value = params.get('sektor') || '';
            sektorSelect.dataset.initialized = '1';
        }
        if (kodeSelect && params.has('kode') && !kodeSelect.dataset.initialized) {
            kodeSelect.value = params.get('kode') || '';
            kodeSelect.dataset.initialized = '1';
        }

        const renderCards = () => {
            const q = (searchInput?.value || '').trim().toLowerCase();
            const sec = sektorSelect?.value || '';
            const kode = kodeSelect?.value || '';

            if (resetBtn) {
                resetBtn.classList.toggle('hidden', q === '' && sec === '' && kode === '');
            }

            if (sectorPillsWrap) {
                const allBtnCls = sec === ''
                    ? 'bg-navy-900 text-white border-navy-900'
                    : 'bg-white text-slate-600 border-slate-200 hover:border-blue-400 hover:text-blue-700';
                let pillsHtml = `<button type="button" data-sector-pill="" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors ${allBtnCls}">Semua Instansi (${instansiList.length})</button>`;
                sectors.forEach((s) => {
                    const cls = sec === s
                        ? 'bg-navy-900 text-white border-navy-900'
                        : 'bg-white text-slate-600 border-slate-200 hover:border-blue-400 hover:text-blue-700';
                    pillsHtml += `<button type="button" data-sector-pill="${esc(s)}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors ${cls}">${esc(s)}</button>`;
                });
                sectorPillsWrap.innerHTML = pillsHtml;
                sectorPillsWrap.querySelectorAll('[data-sector-pill]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        if (sektorSelect) {
                            sektorSelect.value = btn.getAttribute('data-sector-pill') || '';
                            renderCards();
                        }
                    });
                });
            }

            const filtered = instansiList.filter((inst) => {
                if (q) {
                    const hay = `${inst.nama_instansi} ${inst.kode_instansi} ${inst.sektor} ${inst.jenis_data}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                if (sec && String(inst.sektor || '').toLowerCase() !== sec.toLowerCase()) return false;
                if (kode && String(inst.kode_instansi || '').toLowerCase() !== kode.toLowerCase()) return false;
                return true;
            });

            if (!gridEl || !emptyEl) return;
            if (filtered.length === 0) {
                gridEl.classList.add('hidden');
                emptyEl.classList.remove('hidden');
                refreshIcons();
                return;
            }

            emptyEl.classList.add('hidden');
            gridEl.classList.remove('hidden');

            gridEl.innerHTML = filtered.map((inst) => {
                const driveLink = resolveDriveLink(inst.drive_url);
                const spLink = resolveSpreadsheetLink(inst.spreadsheet_url_raw);
                const numStr = String(inst.nomor_urut || 0).padStart(2, '0');

                let driveStatusHtml = '';
                if (inst.drive_source === 'live') {
                    const clr = inst.effective_dokumen > 0 ? 'text-blue-700' : 'text-slate-600';
                    const dot = inst.effective_dokumen > 0 ? 'bg-blue-500' : 'bg-slate-400';
                    driveStatusHtml = `<span class="font-semibold ${clr} inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full ${dot}"></span> ${inst.effective_dokumen} File di Drive</span>`;
                } else if (driveLink.isSpecific) {
                    driveStatusHtml = `<span class="font-semibold text-emerald-700 inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Folder Tersedia</span>`;
                } else if (driveLink.isFallback) {
                    driveStatusHtml = `<span class="font-semibold text-blue-700 inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> Drive Utama</span>`;
                } else {
                    driveStatusHtml = `<span class="font-semibold text-amber-700">Belum diatur</span>`;
                }

                const spStatusHtml = inst.spreadsheet_configured
                    ? `<span class="font-semibold text-emerald-700 inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Terisi</span>`
                    : `<span class="font-semibold text-slate-500">Belum Diisi</span>`;

                const spBtnHtml = spLink.available
                    ? `<a href="${esc(spLink.url)}" target="_blank" rel="noopener noreferrer"
                          class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors shadow-sm">
                            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 shrink-0"></i>
                            <span>Isi Spreadsheet</span>
                            <i data-lucide="external-link" class="w-3 h-3 shrink-0 opacity-85"></i>
                       </a>`
                    : `<button type="button" data-missing-sp="${esc(inst.kode_instansi)}"
                               class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-semibold transition-colors">
                            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 shrink-0"></i>
                            <span>Isi Spreadsheet</span>
                       </button>`;

                const driveBtnHtml = driveLink.available
                    ? `<a href="${esc(driveLink.url)}" target="_blank" rel="noopener noreferrer"
                          class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-xs font-semibold transition-colors shadow-sm">
                            <i data-lucide="upload-cloud" class="w-3.5 h-3.5 shrink-0"></i>
                            <span>Upload Dokumen</span>
                            <i data-lucide="external-link" class="w-3 h-3 shrink-0 opacity-85"></i>
                       </a>`
                    : `<button type="button" data-missing-drive="${esc(inst.kode_instansi)}"
                               class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-100 text-slate-500 text-xs font-semibold cursor-not-allowed">
                            <i data-lucide="upload-cloud" class="w-3.5 h-3.5 shrink-0"></i>
                            <span>Upload Dokumen</span>
                       </button>`;

                return `
                    <article class="agency-card p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blue-50 to-sky-50 border border-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                                        <i data-lucide="${esc(inst.ikon || 'building-2')}" class="w-5 h-5"></i>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-[11px] font-extrabold text-slate-400">#${esc(numStr)}</span>
                                            <span class="px-2.5 py-0.5 rounded-lg bg-navy-900 text-white text-[11px] font-bold tracking-wide">
                                                ${esc(inst.kode_instansi)}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <span class="status-badge ${statusBadgeClass(inst.effective_status)}">
                                    ${esc(inst.effective_status)}
                                </span>
                            </div>

                            <h2 class="mt-4 font-display font-bold text-base sm:text-[17px] text-navy-900 leading-snug">
                                ${esc(inst.nama_instansi)}
                            </h2>
                            ${inst.sektor ? `<div class="mt-1.5 text-[11px] font-semibold text-blue-700">${esc(inst.sektor)}</div>` : ''}
                            ${inst.jenis_data ? `<p class="mt-2 text-xs text-slate-600 leading-relaxed"><span class="font-semibold text-slate-700">Cakupan Data:</span> ${esc(inst.jenis_data)}</p>` : ''}

                            <div class="mt-4 pt-3.5 border-t border-slate-100 space-y-2 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-slate-500">
                                        <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-slate-400"></i>
                                        Link Spreadsheet
                                    </span>
                                    ${spStatusHtml}
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-slate-500">
                                        <i data-lucide="hard-drive" class="w-3.5 h-3.5 text-slate-400"></i>
                                        Folder Google Drive
                                    </span>
                                    ${driveStatusHtml}
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            ${spBtnHtml}
                            ${driveBtnHtml}
                        </div>
                    </article>
                `;
            }).join('');

            refreshIcons();
        };

        if (!gridEl?.dataset.eventsBound) {
            if (gridEl) gridEl.dataset.eventsBound = '1';
            searchInput?.addEventListener('input', renderCards);
            sektorSelect?.addEventListener('change', renderCards);
            kodeSelect?.addEventListener('change', renderCards);
            document.getElementById('instansiFilterForm')?.addEventListener('submit', (e) => {
                e.preventDefault();
                renderCards();
            });
            const clearAll = () => {
                if (searchInput) searchInput.value = '';
                if (sektorSelect) sektorSelect.value = '';
                if (kodeSelect) kodeSelect.value = '';
                renderCards();
            };
            resetBtn?.addEventListener('click', clearAll);
            document.getElementById('instansiEmptyResetBtn')?.addEventListener('click', clearAll);
        }

        renderCards();
    }

    function initMonitoringPage(instansiList) {
        const summary = computeSummary(instansiList);
        const sectors = getSectors(instansiList);

        const setTxt = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        setTxt('monSubtitle', `Memantau berkas yang diunggah pada folder Google Drive serta ketersediaan tautan Google Spreadsheet dari ${summary.total_instansi} perangkat daerah (${summary.folder_terbaca} folder terhubung langsung, ${summary.sudah_spreadsheet} link spreadsheet terisi).`);
        setTxt('monTotalInstansi', String(summary.total_instansi));
        setTxt('monSudahMengirim', String(summary.sudah_mengirim));
        setTxt('monPersenPartisipasi', `${summary.persen_terkirim}% partisipasi`);
        setTxt('monBelumMengirim', String(summary.belum_mengirim));
        setTxt('monSudahSpreadsheet', String(summary.sudah_spreadsheet));
        setTxt('monTotalDokumen', String(summary.total_dokumen));
        setTxt('monSudahSurat', String(summary.sudah_surat));
        setTxt('monBadgeTerkirim', `Upload Drive: ${summary.persen_terkirim}%`);
        setTxt('monBadgeLengkap', `Lengkap: ${summary.persen_lengkap}%`);
        setTxt('monProgressSubtitle', `Persentase instansi yang telah mengunggah dokumen pada folder Google Drive masing-masing.`);

        const progBar = document.getElementById('monProgressBar');
        if (progBar) progBar.style.width = `${summary.persen_terkirim}%`;

        // Charts
        const doughnutCtx = document.getElementById('statusDoughnutChart');
        if (doughnutCtx && window.Chart) {
            const labels = Object.keys(summary.status_counts);
            const values = Object.values(summary.status_counts);
            const colors = labels.map(statusChartColor);

            if (doughnutChartInstance) {
                doughnutChartInstance.data.labels = labels;
                doughnutChartInstance.data.datasets[0].data = values;
                doughnutChartInstance.data.datasets[0].backgroundColor = colors;
                doughnutChartInstance.update();
            } else {
                doughnutChartInstance = new window.Chart(doughnutCtx, {
                    type: 'doughnut',
                    data: {
                        labels,
                        datasets: [{
                            data: values,
                            backgroundColor: colors,
                            borderWidth: 2,
                            borderColor: '#ffffff',
                            hoverOffset: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, padding: 14, font: { family: 'Plus Jakarta Sans', size: 11 } },
                            },
                        },
                    },
                });
            }
        }

        const sectorCtx = document.getElementById('sectorBarChart');
        if (sectorCtx && window.Chart) {
            const sectorStats = {};
            instansiList.forEach((inst) => {
                const sec = String(inst.sektor || 'Lainnya').trim();
                if (!sectorStats[sec]) sectorStats[sec] = { sudah: 0, belum: 0 };
                if (inst.effective_status !== 'Belum Mengirim') sectorStats[sec].sudah++;
                else sectorStats[sec].belum++;
            });

            const sLabels = Object.keys(sectorStats);
            const sudahData = sLabels.map((s) => sectorStats[s].sudah);
            const belumData = sLabels.map((s) => sectorStats[s].belum);

            if (sectorChartInstance) {
                sectorChartInstance.data.labels = sLabels;
                sectorChartInstance.data.datasets[0].data = sudahData;
                sectorChartInstance.data.datasets[1].data = belumData;
                sectorChartInstance.update();
            } else {
                sectorChartInstance = new window.Chart(sectorCtx, {
                    type: 'bar',
                    data: {
                        labels: sLabels,
                        datasets: [
                            { label: 'Sudah Mengirim', data: sudahData, backgroundColor: '#1D4ED8', borderRadius: 6 },
                            { label: 'Belum Mengirim', data: belumData, backgroundColor: '#CBD5E1', borderRadius: 6 },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
                            x: { grid: { display: false }, ticks: { font: { family: 'Plus Jakarta Sans', size: 10 } } },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { usePointStyle: true, padding: 14, font: { family: 'Plus Jakarta Sans', size: 11 } },
                            },
                        },
                    },
                });
            }
        }

        const sektorSelect = document.getElementById('monitoringSektorFilter');
        if (sektorSelect && sektorSelect.options.length <= 1) {
            sectors.forEach((sec) => {
                const opt = document.createElement('option');
                opt.value = sec;
                opt.textContent = sec;
                sektorSelect.appendChild(opt);
            });
        }

        const tbody = document.getElementById('monitoringTableBody');
        const searchInput = document.getElementById('monitoringSearch');
        const sheetFilter = document.getElementById('monitoringSheetFilter');
        const statusFilter = document.getElementById('monitoringStatusFilter');

        const renderTable = () => {
            if (!tbody) return;
            const q = (searchInput?.value || '').toLowerCase().trim();
            const sec = sektorSelect?.value || '';
            const sh = sheetFilter?.value || '';
            const st = statusFilter?.value || '';

            const filtered = instansiList.filter((row) => {
                if (q) {
                    const hay = `${row.kode_instansi} ${row.nama_instansi} ${row.sektor} ${row.catatan || ''}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                if (sec && row.sektor !== sec) return false;
                if (sh === 'terisi' && !row.spreadsheet_configured) return false;
                if (sh === 'kosong' && row.spreadsheet_configured) return false;
                if (st && row.effective_status !== st) return false;
                return true;
            });

            tbody.innerHTML = filtered.map((row) => {
                const driveLink = resolveDriveLink(row.drive_url);
                const spLink = resolveSpreadsheetLink(row.spreadsheet_url_raw);

                let sourceHtml = '';
                if (row.drive_source === 'live') {
                    sourceHtml = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Live Drive</span>`;
                } else if (row.drive_source === 'restricted') {
                    sourceHtml = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold" title="${esc(row.drive_error || 'Buka folder Drive langsung')}"><i data-lucide="lock" class="w-3 h-3"></i> Drive Privat / Offline</span>`;
                } else {
                    sourceHtml = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-semibold">Folder Belum Diatur</span>`;
                }

                const spCellHtml = row.spreadsheet_configured
                    ? `<a href="${esc(spLink.url)}" target="_blank" rel="noopener noreferrer"
                          class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition-colors">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Link Terisi</span>
                            ${row.spreadsheet_accessible && row.spreadsheet_rows > 0 ? `<span class="text-emerald-600 font-semibold">(${row.spreadsheet_rows} brs)</span>` : ''}
                       </a>`
                    : `<span class="status-badge badge-slate">Belum Diisi</span>`;

                const filesCellHtml = (row.drive_source === 'live' && row.drive_files.length > 0)
                    ? `<button type="button" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-bold transition-colors" data-open-files-kode="${esc(row.kode_instansi)}">
                            <i data-lucide="files" class="w-3.5 h-3.5"></i>
                            <span>${row.effective_dokumen} file</span>
                       </button>`
                    : `<span class="font-bold text-slate-700">${row.effective_dokumen} file</span>`;

                const spActHtml = spLink.available
                    ? `<a href="${esc(spLink.url)}" target="_blank" rel="noopener noreferrer"
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold transition-colors">
                            <i data-lucide="file-spreadsheet" class="w-3 h-3"></i>
                            <span>Isi Spreadsheet</span>
                       </a>`
                    : `<button type="button" data-missing-sp="${esc(row.kode_instansi)}"
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-semibold transition-colors">
                            <i data-lucide="file-spreadsheet" class="w-3 h-3"></i>
                            <span>Isi Spreadsheet</span>
                       </button>`;

                const driveActHtml = driveLink.available
                    ? `<a href="${esc(driveLink.url)}" target="_blank" rel="noopener noreferrer"
                          class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-navy-900 hover:bg-blue-700 text-white text-[11px] font-semibold transition-colors">
                            <i data-lucide="upload-cloud" class="w-3 h-3"></i>
                            <span>Upload Dokumen</span>
                       </a>`
                    : `<span class="text-xs text-slate-400">Belum diatur</span>`;

                return `
                    <tr class="hover:bg-blue-50/30 transition-colors">
                        <td class="py-3.5 px-4 font-bold text-slate-400">${esc(row.nomor_urut)}</td>
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-1 rounded-lg bg-navy-900 text-white text-[11px] font-bold whitespace-nowrap">${esc(row.kode_instansi)}</span>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-semibold text-navy-900">${esc(row.nama_instansi)}</div>
                            <div class="text-[11px] text-slate-400">${esc(row.sektor || '')}</div>
                            ${row.catatan ? `<div class="text-xs text-rose-600 mt-0.5">Catatan: ${esc(row.catatan)}</div>` : ''}
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">${sourceHtml}</td>
                        <td class="py-3.5 px-4 whitespace-nowrap">${spCellHtml}</td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">${filesCellHtml}</td>
                        <td class="py-3.5 px-4 whitespace-nowrap"><span class="status-badge ${statusBadgeClass(row.effective_status)}">${esc(row.effective_status)}</span></td>
                        <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap">${esc(formatDateId(row.effective_updated))}</td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">${spActHtml} ${driveActHtml}</div>
                        </td>
                    </tr>
                `;
            }).join('');

            refreshIcons();
        };

        if (tbody && !tbody.dataset.eventsBound) {
            tbody.dataset.eventsBound = '1';
            searchInput?.addEventListener('input', renderTable);
            sektorSelect?.addEventListener('change', renderTable);
            sheetFilter?.addEventListener('change', renderTable);
            statusFilter?.addEventListener('change', renderTable);

            const modal = document.getElementById('driveFilesModal');
            const modalTitle = document.getElementById('driveFilesModalTitle');
            const modalBody = document.getElementById('driveFilesModalBody');
            const modalFolderLink = document.getElementById('driveFilesModalFolderLink');
            const closeModal = () => modal?.classList.add('hidden');
            document.getElementById('driveFilesModalClose')?.addEventListener('click', closeModal);
            document.getElementById('driveFilesModalBackdrop')?.addEventListener('click', closeModal);

            tbody.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-open-files-kode]');
                if (!btn) return;
                const kode = btn.getAttribute('data-open-files-kode');
                const found = getEnrichedInstansi().find((i) => i.kode_instansi === kode);
                if (!found || !modal || !modalTitle || !modalBody) return;

                const driveLink = resolveDriveLink(found.drive_url);
                modalTitle.textContent = `${found.kode_instansi} — ${found.nama_instansi}`;
                if (modalFolderLink) modalFolderLink.setAttribute('href', driveLink.url || '#');

                modalBody.innerHTML = '';
                found.drive_files.forEach((f) => {
                    const item = document.createElement('div');
                    item.className = 'flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs';
                    const left = document.createElement('div');
                    left.className = 'min-w-0';
                    const nameEl = document.createElement('div');
                    nameEl.className = 'font-semibold text-navy-900 truncate';
                    nameEl.textContent = f.name || 'Dokumen';
                    const modEl = document.createElement('div');
                    modEl.className = 'text-[11px] text-slate-400 mt-0.5';
                    modEl.textContent = f.modified ? `Diperbarui: ${f.modified}` : (f.is_folder ? 'Folder' : 'File Google Drive');
                    left.appendChild(nameEl);
                    left.appendChild(modEl);
                    item.appendChild(left);

                    if (f.url) {
                        const link = document.createElement('a');
                        link.href = f.url;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        link.className = 'shrink-0 px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-navy-900 text-white font-semibold transition-colors';
                        link.textContent = 'Buka';
                        item.appendChild(link);
                    }
                    modalBody.appendChild(item);
                });

                modal.classList.remove('hidden');
            });
        }

        renderTable();
    }

    async function fetchLiveDriveStatus(forceRefresh = false) {
        const qs = forceRefresh ? '?refresh=1&_t=' + Date.now() : '';
        const endpoints = [
            `/.netlify/functions/check-drive${qs}`,
            `${basePath}api/check-drive.php${qs}`,
        ];

        for (const ep of endpoints) {
            try {
                const res = await fetch(ep, { cache: 'no-store' });
                if (!res.ok) continue;
                const ct = res.headers.get('content-type') || '';
                if (!ct.includes('application/json')) continue;
                const data = await res.json();
                if (data && typeof data === 'object' && ('folders' in data || 'sheets' in data)) {
                    liveResources = {
                        folders: data.folders || {},
                        sheets: data.sheets || {},
                    };
                    return true;
                }
            } catch {
                // Coba endpoint berikutnya
            }
        }
        return false;
    }

    function renderCurrentPage() {
        const enriched = getEnrichedInstansi();
        if (pageType === 'beranda') {
            renderHomePage(enriched);
        } else if (pageType === 'instansi') {
            initInstansiPage(enriched);
        } else if (pageType === 'monitoring') {
            initMonitoringPage(enriched);
        }
    }

    // Delegasi tombol "missing link" toast
    document.addEventListener('click', (e) => {
        const spBtn = e.target.closest('[data-missing-sp]');
        if (spBtn && window.showToast) {
            const kode = spBtn.getAttribute('data-missing-sp');
            window.showToast(`Tautan Spreadsheet untuk ${kode} belum diisi pada config/drive_links.json.`, 'warning');
        }
        const drBtn = e.target.closest('[data-missing-drive]');
        if (drBtn && window.showToast) {
            const kode = drBtn.getAttribute('data-missing-drive');
            window.showToast(`Tautan Folder Upload untuk ${kode} belum diisi pada config/drive_links.json.`, 'warning');
        }
    });

    document.addEventListener('DOMContentLoaded', async () => {
        try {
            const cfgRes = await fetch(`${basePath}config/drive_links.json?v=${Date.now()}`, { cache: 'no-store' });
            if (cfgRes.ok) {
                portalConfig = await cfgRes.json();
                applyGlobalSettings();
                renderCurrentPage();
            }
        } catch (err) {
            console.error('Gagal memuat config/drive_links.json:', err);
        }

        if (portalConfig?.enable_live_drive_check !== false) {
            const forceInit = new URLSearchParams(window.location.search).get('refresh') === '1';
            const ok = await fetchLiveDriveStatus(forceInit);
            if (ok) {
                renderCurrentPage();
            }
        }

        const syncBtn = document.getElementById('syncDriveBtn');
        if (syncBtn) {
            syncBtn.addEventListener('click', async () => {
                syncBtn.disabled = true;
                const icon = syncBtn.querySelector('svg, i');
                if (icon) icon.classList.add('animate-spin');
                const ok = await fetchLiveDriveStatus(true);
                renderCurrentPage();
                if (icon) icon.classList.remove('animate-spin');
                syncBtn.disabled = false;
                if (window.showToast) {
                    window.showToast(
                        ok ? 'Sinkronisasi folder Google Drive & Spreadsheet selesai.' : 'Tidak dapat terhubung ke layanan cek Drive saat ini.',
                        ok ? 'success' : 'warning'
                    );
                }
            });
        }
    });
})();
