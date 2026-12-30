/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * ============================================================================
 * HOA Downloader — Persistent IndexedDB Download Resume Store
 * ============================================================================
 * Purpose:
 *   Persists paused/in-progress download metadata and downloaded byte chunks in
 *   IndexedDB (inspired by Flixmate's flixmate.save.json) so Pause/Resume
 *   survives page reloads or accidental tab closes without restarting from 0%.
 *
 * Security / Key Invariants:
 *   - Gracefully no-ops in Private/Incognito browsers or quota-exceeded errors.
 *   - Automatically prunes stale tasks older than 48 hours to avoid disk bloat.
 *
 * Related Files:
 *   - public/js/hoa-dlm-engine.js
 *   - resources/views/downloader/downloader.download-manager-script.blade.php
 * ============================================================================
 */
(() => {
    const DB_NAME = 'hoa_downloader_store';
    const DB_VERSION = 1;
    const META_STORE = 'tasks';
    const CHUNK_STORE = 'chunks';
    const MAX_AGE_MS = 48 * 3600 * 1000;

    let dbPromise = null;

    function openDb() {
        if (typeof indexedDB === 'undefined') return Promise.resolve(null);
        if (!dbPromise) {
            dbPromise = new Promise((resolve) => {
                try {
                    const req = indexedDB.open(DB_NAME, DB_VERSION);
                    req.onupgradeneeded = (e) => {
                        const db = e.target.result;
                        if (!db.objectStoreNames.contains(META_STORE)) {
                            db.createObjectStore(META_STORE, { keyPath: 'key' });
                        }
                        if (!db.objectStoreNames.contains(CHUNK_STORE)) {
                            const cs = db.createObjectStore(CHUNK_STORE, { keyPath: ['taskKey', 'seq'] });
                            cs.createIndex('byTask', 'taskKey', { unique: false });
                        }
                    };
                    req.onsuccess = () => resolve(req.result);
                    req.onerror = () => resolve(null);
                } catch {
                    resolve(null);
                }
            });
        }
        return dbPromise;
    }

    function runTx(storeNames, mode, fn) {
        return openDb().then((db) => {
            if (!db) return null;
            return new Promise((resolve) => {
                try {
                    const tx = db.transaction(storeNames, mode);
                    const out = fn(tx);
                    tx.oncomplete = () => resolve(out && out._result !== undefined ? out._result : true);
                    tx.onerror = () => resolve(null);
                    tx.onabort = () => resolve(null);
                } catch {
                    resolve(null);
                }
            });
        });
    }

    async function saveMeta(meta) {
        if (!meta || !meta.key) return false;
        const record = { ...meta, updatedAt: Date.now() };
        return Boolean(await runTx([META_STORE], 'readwrite', (tx) => {
            tx.objectStore(META_STORE).put(record);
        }));
    }

    async function saveChunk(taskKey, seq, bytes) {
        if (!taskKey || !bytes) return false;
        const data = bytes instanceof Uint8Array ? bytes : new Uint8Array(bytes);
        return Boolean(await runTx([CHUNK_STORE], 'readwrite', (tx) => {
            tx.objectStore(CHUNK_STORE).put({ taskKey, seq, data });
        }));
    }

    async function loadChunks(taskKey) {
        const db = await openDb();
        if (!db || !taskKey) return [];
        return new Promise((resolve) => {
            try {
                const tx = db.transaction([CHUNK_STORE], 'readonly');
                const idx = tx.objectStore(CHUNK_STORE).index('byTask');
                const req = idx.getAll(IDBKeyRange.only(taskKey));
                req.onsuccess = () => {
                    const rows = Array.isArray(req.result) ? req.result : [];
                    rows.sort((a, b) => a.seq - b.seq);
                    resolve(rows);
                };
                req.onerror = () => resolve([]);
            } catch {
                resolve([]);
            }
        });
    }

    async function listTasks() {
        const db = await openDb();
        if (!db) return [];
        return new Promise((resolve) => {
            try {
                const tx = db.transaction([META_STORE], 'readonly');
                const req = tx.objectStore(META_STORE).getAll();
                req.onsuccess = () => {
                    const now = Date.now();
                    const all = Array.isArray(req.result) ? req.result : [];
                    const fresh = [];
                    all.forEach((t) => {
                        if (now - Number(t.updatedAt || 0) > MAX_AGE_MS) {
                            deleteTask(t.key).catch(() => {});
                        } else {
                            fresh.push(t);
                        }
                    });
                    resolve(fresh.sort((a, b) => Number(b.updatedAt || 0) - Number(a.updatedAt || 0)));
                };
                req.onerror = () => resolve([]);
            } catch {
                resolve([]);
            }
        });
    }

    async function deleteTask(taskKey) {
        const db = await openDb();
        if (!db || !taskKey) return false;
        return new Promise((resolve) => {
            try {
                const tx = db.transaction([META_STORE, CHUNK_STORE], 'readwrite');
                tx.objectStore(META_STORE).delete(taskKey);
                const idx = tx.objectStore(CHUNK_STORE).index('byTask');
                const keyReq = idx.getAllKeys(IDBKeyRange.only(taskKey));
                keyReq.onsuccess = () => {
                    const cs = tx.objectStore(CHUNK_STORE);
                    (keyReq.result || []).forEach((k) => cs.delete(k));
                };
                tx.oncomplete = () => resolve(true);
                tx.onerror = () => resolve(false);
            } catch {
                resolve(false);
            }
        });
    }

    function makeTaskKey(filename, url) {
        const raw = `${filename || ''}|${String(url || '').slice(0, 180)}`;
        let h = 2166136261;
        for (let i = 0; i < raw.length; i++) {
            h ^= raw.charCodeAt(i);
            h = Math.imul(h, 16777619);
        }
        return `dl_${(h >>> 0).toString(16)}`;
    }

    window.HoaDlmStore = {
        saveMeta,
        saveChunk,
        loadChunks,
        listTasks,
        deleteTask,
        makeTaskKey,
    };
})();
