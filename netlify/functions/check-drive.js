/**
 * Netlify Serverless Function: /.netlify/functions/check-drive
 * Membaca config/drive_links.json dan memeriksa langsung isi folder Google Drive
 * serta Google Spreadsheet setiap perangkat daerah secara paralel (tanpa database).
 */

const fs = require('fs');
const path = require('path');

function loadConfig() {
    const candidates = [
        path.resolve(__dirname, '../../config/drive_links.json'),
        path.resolve(process.cwd(), 'config/drive_links.json'),
    ];
    for (const p of candidates) {
        if (fs.existsSync(p)) {
            return JSON.parse(fs.readFileSync(p, 'utf8'));
        }
    }
    return { instansi: [], enable_live_drive_check: true };
}

function extractFolderId(url) {
    if (!url || typeof url !== 'string' || !/drive\.google\.com/i.test(url)) return '';
    const m1 = url.match(/drive\.google\.com\/(?:drive\/(?:u\/\d+\/)?)?folders\/([A-Za-z0-9_-]{10,})/i);
    if (m1) return m1[1];
    const m2 = url.match(/[?&]id=([A-Za-z0-9_-]{10,})/i);
    return m2 ? m2[1] : '';
}

function extractSheetId(url) {
    if (!url || typeof url !== 'string' || !/docs\.google\.com\/spreadsheets/i.test(url)) return '';
    const m = url.match(/docs\.google\.com\/spreadsheets\/d\/([A-Za-z0-9_-]{10,})/i);
    return m ? m[1] : '';
}

function decodeHtmlEntities(str) {
    return String(str || '')
        .replace(/&amp;/g, '&')
        .replace(/&lt;/g, '<')
        .replace(/&gt;/g, '>')
        .replace(/&quot;/g, '"')
        .replace(/&#39;/g, "'")
        .replace(/&#(\d+);/g, (_, code) => String.fromCharCode(Number(code)));
}

function stripTags(str) {
    return decodeHtmlEntities(String(str || '').replace(/<[^>]*>/g, '')).replace(/\s+/g, ' ').trim();
}

function parseEmbeddedFolderHtml(html, effectiveUrl = '') {
    if (!html || !html.trim()) {
        return { accessible: false, file_count: 0, files: [], latest_modified: '', error: 'Respon kosong dari Google Drive' };
    }
    if (
        (effectiveUrl && /accounts\.google\.com/i.test(effectiveUrl)) ||
        /accounts\.google\.com\/ServiceLogin/i.test(html) ||
        /Sign in - Google Accounts/i.test(html)
    ) {
        return { accessible: false, file_count: 0, files: [], latest_modified: '', error: 'Folder Google Drive memerlukan login / akses privat' };
    }
    if (!/flip-entries|flip-empty-folder|flip-entry/i.test(html)) {
        return { accessible: false, file_count: 0, files: [], latest_modified: '', error: 'Struktur folder Google Drive tidak terbaca' };
    }

    const chunks = html.split('<div class="flip-entry"');
    const files = [];
    let latestModified = '';

    for (let i = 1; i < chunks.length; i++) {
        const chunk = chunks[i];
        const titleMatch = chunk.match(/class="flip-entry-title"[^>]*>([\s\S]*?)<\/div>/i);
        const name = titleMatch ? stripTags(titleMatch[1]) : '';
        if (!name) continue;

        const hrefMatch = chunk.match(/<a[^>]+href="([^"]+)"/i);
        let href = hrefMatch ? decodeHtmlEntities(hrefMatch[1].trim()) : '';
        if (href.startsWith('/')) {
            href = 'https://drive.google.com' + href;
        }
        if (!/^https?:\/\//i.test(href)) {
            href = '';
        }

        const modMatch = chunk.match(/class="flip-entry-last-modified"[^>]*>([\s\S]*?)<\/div>\s*<\/div>/i)
            || chunk.match(/class="flip-entry-last-modified"[^>]*>([\s\S]*?)<\/div>/i);
        const modified = modMatch ? stripTags(modMatch[1]) : '';
        if (!latestModified && modified) {
            latestModified = modified;
        }

        files.push({
            name,
            url: href,
            modified,
            is_folder: href !== '' && /\/folders\//i.test(href),
        });
    }

    return {
        accessible: true,
        file_count: files.length,
        files,
        latest_modified: latestModified,
        error: '',
    };
}

function parseSheetCsv(body, effectiveUrl = '') {
    if (!body || !body.trim()) {
        return { accessible: false, row_count: 0, error: 'Respon kosong' };
    }
    if (
        (effectiveUrl && /accounts\.google\.com/i.test(effectiveUrl)) ||
        /<!DOCTYPE html|<html/i.test(body)
    ) {
        return { accessible: false, row_count: 0, error: 'Spreadsheet belum dibuka akses view-nya' };
    }
    const lines = body.trim().split(/\r?\n/);
    let rowCount = 0;
    for (const line of lines) {
        if (line.replace(/[,"]/g, '').trim() !== '') {
            rowCount++;
        }
    }
    return { accessible: true, row_count: rowCount, error: '' };
}

async function fetchWithTimeout(url) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 6500);
    try {
        const res = await fetch(url, {
            method: 'GET',
            redirect: 'follow',
            signal: controller.signal,
            headers: {
                'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            },
        });
        const text = await res.text();
        return { ok: res.ok, status: res.status, url: res.url || url, body: text, error: '' };
    } catch (err) {
        return { ok: false, status: 0, url, body: '', error: err && err.message ? err.message : 'Fetch gagal' };
    } finally {
        clearTimeout(timer);
    }
}

exports.handler = async function (event) {
    try {
        const cfg = loadConfig();
        const instansi = Array.isArray(cfg.instansi) ? cfg.instansi : [];
        const enabled = cfg.enable_live_drive_check !== false;

        if (!enabled) {
            return {
                statusCode: 200,
                headers: { 'Content-Type': 'application/json; charset=utf-8' },
                body: JSON.stringify({ enabled: false, folders: {}, sheets: {} }),
            };
        }

        const folderIds = [...new Set(instansi.map((i) => extractFolderId(i.drive_url)).filter(Boolean))];
        const sheetIds = [...new Set(instansi.map((i) => extractSheetId(i.spreadsheet_url || i.drive_data_url)).filter(Boolean))];

        const folders = {};
        const sheets = {};

        const tasks = [
            ...folderIds.map(async (fid) => {
                const target = `https://drive.google.com/embeddedfolderview?id=${encodeURIComponent(fid)}#list`;
                const r = await fetchWithTimeout(target);
                folders[fid] = r.ok
                    ? parseEmbeddedFolderHtml(r.body, r.url)
                    : { accessible: false, file_count: 0, files: [], latest_modified: '', error: r.error || `HTTP ${r.status}` };
            }),
            ...sheetIds.map(async (sid) => {
                const target = `https://docs.google.com/spreadsheets/d/${encodeURIComponent(sid)}/gviz/tq?tqx=out:csv`;
                const r = await fetchWithTimeout(target);
                sheets[sid] = r.ok
                    ? parseSheetCsv(r.body, r.url)
                    : { accessible: false, row_count: 0, error: r.error || `HTTP ${r.status}` };
            }),
        ];

        await Promise.all(tasks);

        const isRefresh = event && event.queryStringParameters && event.queryStringParameters.refresh === '1';

        return {
            statusCode: 200,
            headers: {
                'Content-Type': 'application/json; charset=utf-8',
                'Cache-Control': isRefresh ? 'no-store' : 'public, max-age=15',
            },
            body: JSON.stringify({
                enabled: true,
                generated_at: new Date().toISOString(),
                folders,
                sheets,
            }),
        };
    } catch (err) {
        return {
            statusCode: 500,
            headers: { 'Content-Type': 'application/json; charset=utf-8' },
            body: JSON.stringify({ enabled: false, folders: {}, sheets: {}, error: String(err) }),
        };
    }
};
