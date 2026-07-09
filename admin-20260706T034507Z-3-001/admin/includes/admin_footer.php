<?php
/**
 * Admin layout footer – closes main and page.
 */
?>
        </main>
    </div>

    <div id="admin-alert-modal" class="fixed inset-0 z-[200] hidden items-center justify-center p-4 sm:p-6 bg-slate-900/50 backdrop-blur-sm" role="alertdialog" aria-modal="true" aria-labelledby="admin-alert-title" aria-describedby="admin-alert-message">
        <div class="admin-alert-dialog relative w-full max-w-md rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200/80 overflow-hidden" onclick="event.stopPropagation()">
            <div class="flex items-start gap-4 p-6 pb-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="min-w-0 flex-1 pt-0.5">
                    <h2 id="admin-alert-title" class="text-lg font-semibold text-slate-900 tracking-tight">BC-RESERVA Admin</h2>
                    <p id="admin-alert-message" class="mt-2 text-sm text-slate-600 leading-relaxed whitespace-pre-wrap break-words"></p>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-6 py-4 bg-slate-50/80 border-t border-slate-100">
                <button type="button" id="admin-alert-ok" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 transition-colors">OK</button>
            </div>
        </div>
    </div>

    <div id="admin-confirm-modal" class="fixed inset-0 z-[201] hidden items-center justify-center p-4 sm:p-6 bg-slate-900/50 backdrop-blur-sm" role="alertdialog" aria-modal="true" aria-labelledby="admin-confirm-title" aria-describedby="admin-confirm-message">
        <div class="admin-confirm-dialog relative w-full max-w-md rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200/80 overflow-hidden" onclick="event.stopPropagation()">
            <div class="flex items-start gap-4 p-6 pb-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div class="min-w-0 flex-1 pt-0.5">
                    <h2 id="admin-confirm-title" class="text-lg font-semibold text-slate-900 tracking-tight">Please confirm</h2>
                    <p id="admin-confirm-message" class="mt-2 text-sm text-slate-600 leading-relaxed whitespace-pre-wrap break-words"></p>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-6 py-4 bg-slate-50/80 border-t border-slate-100">
                <button type="button" id="admin-confirm-cancel" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 transition-colors">Cancel</button>
                <button type="button" id="admin-confirm-ok" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 transition-colors">OK</button>
            </div>
        </div>
    </div>

    <script>
    (function() {
        var main = document.querySelector('.admin-main');
        var sidebar = document.getElementById('admin-sidebar');
        if (main && sidebar) {
            sidebar.querySelectorAll('a.admin-sidebar-link').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    var href = this.getAttribute('href');
                    if (!href || href === '#' || href.startsWith('http') || href.startsWith('//') || this.getAttribute('target') === '_blank') return;
                    if (href.indexOf('../') === 0) return;
                    e.preventDefault();
                    main.classList.add('page-transition-out');
                    setTimeout(function() {
                        window.location.href = href;
                    }, 280);
                });
            });
        }
    })();
    (function() {
        var addModal = document.getElementById('addModal');
        if (!addModal) return;
        function syncModalScrollLock() {
            var isOpen = !addModal.classList.contains('hidden');
            document.body.classList.toggle('admin-modal-open', isOpen);
        }
        syncModalScrollLock();
        var observer = new MutationObserver(syncModalScrollLock);
        observer.observe(addModal, { attributes: true, attributeFilter: ['class'] });
        window.addEventListener('beforeunload', function() {
            observer.disconnect();
        });
    })();
    (function() {
        var modal = document.getElementById('admin-alert-modal');
        var msgEl = document.getElementById('admin-alert-message');
        var okBtn = document.getElementById('admin-alert-ok');
        if (!modal || !msgEl || !okBtn) return;
        var prevActive = null;
        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (prevActive && typeof prevActive.focus === 'function') {
                try { prevActive.focus(); } catch (e) {}
            }
            prevActive = null;
        }
        function openModal(message) {
            prevActive = document.activeElement;
            msgEl.textContent = message != null ? String(message) : '';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            okBtn.focus();
        }
        window.alert = function(message) {
            openModal(message);
        };
        okBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function(e) {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                e.preventDefault();
                closeModal();
            }
        });
    })();
    (function() {
        var modal = document.getElementById('admin-confirm-modal');
        var msgEl = document.getElementById('admin-confirm-message');
        var okBtn = document.getElementById('admin-confirm-ok');
        var cancelBtn = document.getElementById('admin-confirm-cancel');
        if (!modal || !msgEl || !okBtn || !cancelBtn) return;
        var pendingResolve = null;
        var prevActive = null;
        function closeConfirm(result) {
            var resolve = pendingResolve;
            pendingResolve = null;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (prevActive && typeof prevActive.focus === 'function') {
                try { prevActive.focus(); } catch (e) {}
            }
            prevActive = null;
            if (resolve) resolve(!!result);
        }
        function openConfirm(message) {
            return new Promise(function(resolve) {
                if (pendingResolve) {
                    pendingResolve(false);
                }
                pendingResolve = resolve;
                prevActive = document.activeElement;
                msgEl.textContent = message != null ? String(message) : '';
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                okBtn.focus();
            });
        }
        window.adminConfirm = function(message) {
            return openConfirm(message);
        };
        window.adminConfirmSubmit = function(event, message) {
            if (event && event.preventDefault) event.preventDefault();
            var form = event && event.target;
            if (!form || form.nodeName !== 'FORM') return false;
            openConfirm(message).then(function(ok) {
                if (ok) {
                    if (typeof HTMLFormElement !== 'undefined' && HTMLFormElement.prototype.submit) {
                        HTMLFormElement.prototype.submit.call(form);
                    } else {
                        form.submit();
                    }
                }
            });
            return false;
        };
        okBtn.addEventListener('click', function() { closeConfirm(true); });
        cancelBtn.addEventListener('click', function() { closeConfirm(false); });
        modal.addEventListener('click', function(e) {
            if (e.target === modal) closeConfirm(false);
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                e.preventDefault();
                closeConfirm(false);
            }
        });
    })();
    </script>
</body>
</html>
