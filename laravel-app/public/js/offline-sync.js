(function (global) {
    'use strict';

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch((err) => {
                console.warn('Service Worker erregistro errorea:', err);
            });
        });
    }

    function generateUuid() {
        if (global.crypto && typeof global.crypto.randomUUID === 'function') {
            return global.crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
            const r = (Math.random() * 16) | 0;
            const v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    global.offlineShell = function offlineShell() {
        return {
            online: navigator.onLine,
            menuIrekita: false,
            syncing: false,
            pendingCount: 0,
            queueItems: [],
            toasts: [],

            _initialized: false,

            async init() {
                if (this._initialized) return;
                this._initialized = true;
                window.addEventListener('online', async () => {
                    await this.checkConnectivity(true);
                });
                window.addEventListener('offline', () => {
                    this.markOffline();
                });

                await this.refreshQueue();
                await this.checkConnectivity(false);

                // Konexioaren jarraipena (offline dagoenean birkonektatzea detektatzeko)
                setInterval(() => {
                    if (!this.online || this.pendingCount > 0) {
                        this.checkConnectivity(true);
                    }
                }, 10000);
            },

            markOffline() {
                const wasOnline = this.online;
                this.online = false;
                if (wasOnline) {
                    this.pushToast('Offline modua aktibo. Aldaketak tokian gordeko dira.', 'abisua');
                }
            },

            async checkConnectivity(notifyOnReconnect = false) {
                if (!navigator.onLine) {
                    this.markOffline();
                    return false;
                }
                try {
                    const res = await fetch('/up', {
                        method: 'GET',
                        cache: 'no-store',
                        credentials: 'same-origin',
                    });
                    if (!res.ok) {
                        this.markOffline();
                        return false;
                    }
                    const wasOffline = !this.online;
                    this.online = true;
                    if (wasOffline && notifyOnReconnect) {
                        this.pushToast('Konexioa berreskuratu da. Sinkronizatzen...', 'arrakasta');
                    }
                    if (this.pendingCount > 0) {
                        await this.syncNow();
                    } else {
                        await this.refreshSnapshot();
                    }
                    return true;
                } catch (e) {
                    this.markOffline();
                    return false;
                }
            },

            pushToast(message, type = 'arrakasta') {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, message, type });
                setTimeout(() => {
                    this.toasts = this.toasts.filter((t) => t.id !== id);
                }, 5500);
            },

            async refreshQueue() {
                if (!global.OfflineDB) return;
                try {
                    const items = await global.OfflineDB.getQueue();
                    this.queueItems = items;
                    this.pendingCount = items.length;
                } catch (e) {
                    console.warn('IndexedDB error:', e);
                }
            },

            async refreshSnapshot() {
                if (!this.online || !global.OfflineDB) return;
                try {
                    const res = await fetch('/api/offline/snapshot', {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    await global.OfflineDB.setSnapshot('artikuluak', data.artikuluak || []);
                    await global.OfflineDB.setSnapshot('kategoriak', data.kategoriak || []);
                    await global.OfflineDB.setSnapshot('kokalekuak', data.kokalekuak || []);
                    await global.OfflineDB.setSnapshot('erreklamazioak', data.erreklamazioak || []);
                    await global.OfflineDB.setSnapshot('mugimenduak', data.mugimenduak || []);
                    await global.OfflineDB.setSnapshot('meta', {
                        synced_at: data.synced_at,
                        user: data.user,
                    });
                    window.dispatchEvent(new CustomEvent('galdutakoak:snapshot-updated'));
                } catch (e) {
                    this.markOffline();
                }
            },

            async handleOfflineForm(event, action, entityId = null, onQueued = null) {
                if (this.online && navigator.onLine) {
                    return; // Online moduan Laravel inprimaki arrunta bidaltzen da
                }

                event.preventDefault();
                const form = event.target;
                const formData = new FormData(form);
                const payload = {};
                const files = [];

                for (const [key, value] of formData.entries()) {
                    if (key === '_token' || key === '_method') continue;
                    if (value instanceof File) {
                        if (value.size > 0) {
                            files.push({
                                field: key,
                                name: value.name,
                                type: value.type || 'application/octet-stream',
                                blob: value,
                            });
                        }
                    } else {
                        payload[key] = value;
                    }
                }

                const katSelect = form.querySelector('select[name="id_kategoria"]');
                if (katSelect && katSelect.selectedIndex > 0) {
                    payload.kategoria_izena = katSelect.options[katSelect.selectedIndex].text.trim();
                }
                const kokSelect = form.querySelector('select[name="id_kokalekua"]');
                if (kokSelect && kokSelect.selectedIndex > 0) {
                    payload.kokalekua_izena = kokSelect.options[kokSelect.selectedIndex].text.trim();
                }

                const uuid = generateUuid();
                const tempId = action === 'artikulua.create'
                    ? 'OFFLINE-' + String(this.pendingCount + 1).padStart(3, '0')
                    : null;

                await global.OfflineDB.enqueue({
                    client_uuid: uuid,
                    action,
                    entity_id: entityId,
                    temp_id: tempId,
                    summary: payload.a_izena || payload.deskribapena || payload.id_artikulua || payload.izena || action,
                    payload,
                    files,
                });

                await this.refreshQueue();
                window.dispatchEvent(new CustomEvent('galdutakoak:snapshot-updated'));
                form.reset();
                if (typeof onQueued === 'function') {
                    onQueued();
                }
                this.pushToast('Offline moduan gordeta (sinkronizatzeko zain).', 'abisua');
            },

            async syncNow() {
                if (this.syncing || !global.OfflineDB) return;
                const items = await global.OfflineDB.getQueue();
                if (items.length === 0) return;

                this.syncing = true;
                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const body = new FormData();
                    const ops = items.map((item) => ({
                        client_uuid: item.client_uuid,
                        action: item.action,
                        entity_id: item.entity_id,
                        payload: item.payload,
                    }));
                    body.append('operations', JSON.stringify(ops));

                    for (const item of items) {
                        for (const f of item.files || []) {
                            body.append(`file_${item.client_uuid}_${f.field}`, f.blob, f.name);
                        }
                    }

                    const res = await fetch('/api/offline/sync', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            Accept: 'application/json',
                        },
                        body,
                        credentials: 'same-origin',
                    });

                    if (res.status === 401 || res.status === 419) {
                        this.pushToast('Saioa iraungi da. Hasi saioa berriro (ilara ez da galdu).', 'errorea');
                        return;
                    }

                    if (!res.ok) {
                        this.pushToast('Sinkronizazio errorea (' + res.status + ').', 'errorea');
                        return;
                    }

                    const data = await res.json();
                    let syncedCount = 0;
                    let failedCount = 0;

                    for (const r of data.results || []) {
                        const match = items.find((i) => i.client_uuid === r.client_uuid);
                        if (!match) continue;
                        if (r.status === 'synced') {
                            await global.OfflineDB.removeQueueItem(match.id);
                            syncedCount++;
                        } else {
                            await global.OfflineDB.updateQueueItem(match.id, {
                                status: 'failed',
                                error: r.error || 'Errorea sinkronizatzean',
                            });
                            failedCount++;
                        }
                    }

                    this.online = true;
                    await this.refreshQueue();
                    await this.refreshSnapshot();

                    if (syncedCount > 0 && failedCount === 0) {
                        this.pushToast(`${syncedCount} eragiketa ondo sinkronizatu dira.`, 'arrakasta');
                    } else if (failedCount > 0) {
                        this.pushToast(`${syncedCount} sinkronizatuta, ${failedCount} erroreekin. Begiratu ilara.`, 'errorea');
                    }
                } catch (e) {
                    this.markOffline();
                } finally {
                    this.syncing = false;
                }
            },

            openSyncModal() {
                this.refreshQueue();
                this.$refs.syncDialog?.showModal();
            },

            async removeQueueItem(id) {
                await global.OfflineDB.removeQueueItem(id);
                await this.refreshQueue();
                window.dispatchEvent(new CustomEvent('galdutakoak:snapshot-updated'));
            },

            async handleLogout(event) {
                const form = event.target;
                if (this.pendingCount > 0) {
                    const proceed = confirm(
                        'Sinkronizatu gabeko ' + this.pendingCount + ' aldaketa daude. Saioa itxi nahi duzu? (Tokiko datu-kopia garbituko da pribatutasunagatik.)'
                    );
                    if (!proceed) {
                        event.preventDefault();
                        return;
                    }
                }

                event.preventDefault();
                try {
                    if (global.OfflineDB && typeof global.OfflineDB.clearSnapshots === 'function') {
                        await global.OfflineDB.clearSnapshots();
                    }
                    if ('caches' in global) {
                        const keys = await caches.keys();
                        await Promise.all(
                            keys
                                .filter((k) => k.startsWith('galdutakoak-pages-'))
                                .map((k) => caches.delete(k))
                        );
                    }
                } catch (e) {
                    console.warn('Logout garbiketa errorea:', e);
                }
                form.submit();
            },
        };
    };
})(window);
