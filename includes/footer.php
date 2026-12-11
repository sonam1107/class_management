        </main>
        <footer class="footer">
            <span>&copy; <?= date('Y') ?> Class Management System</span>
            <span>Built with PHP &amp; MySQL</span>
        </footer>
    </div>
</div>

<!-- Delete confirmation dialog -->
<div class="modal" id="confirmModal" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
        <div class="modal-icon"><?= icon('trash', 26) ?></div>
        <h3 id="confirmTitle">Are you sure?</h3>
        <p id="confirmText">This record will be permanently deleted.</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-light" id="confirmNo">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirmYes"><?= icon('trash', 16) ?>Yes, delete</button>
        </div>
    </div>
</div>

<script>
(function () {
    // Mobile sidebar
    const body = document.body;
    document.getElementById('menuBtn').addEventListener('click', () => body.classList.add('nav-open'));
    document.getElementById('overlay').addEventListener('click', () => body.classList.remove('nav-open'));

    // Sidebar dropdowns: hover opens them (CSS); a click/tap toggles them for touch screens
    document.querySelectorAll('.nav-group-title').forEach(btn => {
        btn.addEventListener('click', () => {
            const g = btn.parentElement;
            const isOpen = g.classList.contains('expanded') || (g.classList.contains('open') && !g.classList.contains('collapsed'));
            g.classList.toggle('expanded', !isOpen);
            g.classList.toggle('collapsed', isOpen);
            btn.setAttribute('aria-expanded', String(!isOpen));
        });
    });

    // Toast: close button + auto hide
    document.querySelectorAll('.toast').forEach(t => {
        const hide = () => { t.classList.add('hide'); setTimeout(() => t.remove(), 300); };
        t.querySelector('.toast-close').addEventListener('click', hide);
        setTimeout(hide, 5000);
    });

    // Styled confirm dialog for delete forms
    const modal = document.getElementById('confirmModal');
    let pending = null;
    const close = () => { modal.classList.remove('show'); modal.setAttribute('aria-hidden', 'true'); pending = null; };
    document.querySelectorAll('form[data-confirm]').forEach(f => {
        f.addEventListener('submit', e => {
            if (f.dataset.confirmed) return;
            e.preventDefault();
            pending = f;
            document.getElementById('confirmText').textContent = f.dataset.confirm;
            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
            document.getElementById('confirmNo').focus();
        });
    });
    document.getElementById('confirmYes').addEventListener('click', () => {
        if (pending) { pending.dataset.confirmed = '1'; pending.submit(); }
    });
    document.getElementById('confirmNo').addEventListener('click', close);
    modal.addEventListener('click', e => { if (e.target === modal) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { close(); body.classList.remove('nav-open'); } });
})();
</script>
</body>
</html>
