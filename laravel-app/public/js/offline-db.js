(function (global) {
    'use strict';

    const DB_NAME = 'galdutakoak_offline_v1';
    const DB_VERSION = 1;
    let dbPromise = null;

    function openDB() {
        if (dbPromise) {
            return dbPromise;
        }
        dbPromise = new Promise((resolve, reject) => {
            if (!('indexedDB' in global)) {
                reject(new Error('IndexedDB ez dago erabilgarri'));
                return;
            }
            const req = indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = (e) => {
                const db = e.target.result;
                if (!db.objectStoreNames.contains('snapshot')) {
                    db.createObjectStore('snapshot', { keyPath: 'key' });
                }
                if (!db.objectStoreNames.contains('sync_queue')) {
                    const store = db.createObjectStore('sync_queue', { keyPath: 'id', autoIncrement: true });
                    store.createIndex('client_uuid', 'client_uuid', { unique: true });
                    store.createIndex('status', 'status', { unique: false });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
        return dbPromise;
    }

    async function setSnapshot(key, value) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('snapshot', 'readwrite');
            tx.objectStore('snapshot').put({ key, value, updated_at: Date.now() });
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error);
        });
    }

    async function getSnapshot(key) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('snapshot', 'readonly');
            const req = tx.objectStore('snapshot').get(key);
            req.onsuccess = () => resolve(req.result ? req.result.value : null);
            req.onerror = () => reject(req.error);
        });
    }

    async function enqueue(entry) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('sync_queue', 'readwrite');
            const req = tx.objectStore('sync_queue').add({
                client_uuid: entry.client_uuid,
                action: entry.action,
                entity_id: entry.entity_id || null,
                temp_id: entry.temp_id || null,
                summary: entry.summary || entry.action,
                payload: entry.payload || {},
                files: entry.files || [],
                status: 'pending',
                error: null,
                created_at: new Date().toISOString(),
            });
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function getQueue() {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('sync_queue', 'readonly');
            const req = tx.objectStore('sync_queue').getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
    }

    async function updateQueueItem(id, patch) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('sync_queue', 'readwrite');
            const store = tx.objectStore('sync_queue');
            const getReq = store.get(id);
            getReq.onsuccess = () => {
                if (!getReq.result) {
                    resolve(false);
                    return;
                }
                store.put(Object.assign({}, getReq.result, patch));
            };
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error);
        });
    }

    async function removeQueueItem(id) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('sync_queue', 'readwrite');
            tx.objectStore('sync_queue').delete(id);
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error);
        });
    }

    async function clearSnapshots() {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction('snapshot', 'readwrite');
            tx.objectStore('snapshot').clear();
            tx.oncomplete = () => resolve(true);
            tx.onerror = () => reject(tx.error);
        });
    }

    global.OfflineDB = {
        openDB,
        setSnapshot,
        getSnapshot,
        enqueue,
        getQueue,
        updateQueueItem,
        removeQueueItem,
        clearSnapshots,
    };
})(window);
