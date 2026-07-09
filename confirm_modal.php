<?php
/**
 * confirm_modal.php
 * Ortak "silme onayı" modalı. JS confirm() yerine kullanılır.
 * Kullanım: bir silme linkine onclick="return bkConfirmSil(this.href, 'Mesaj?')" ekle,
 * sayfanın sonunda (</body> öncesi) require 'confirm_modal.php'; çağır.
 */
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<div class="modal fade" id="bkConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div style="font-size:36px;">🗑️</div>
                <p class="mb-0 mt-2" id="bkConfirmMesaj">Silmek istediğinize emin misiniz?</p>
            </div>
            <div class="modal-footer border-0 justify-content-center pb-4">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Vazgeç</button>
                <a href="#" id="bkConfirmLink" class="btn btn-danger">Evet, Sil</a>
            </div>
        </div>
    </div>
</div>
<script>
function bkConfirmSil(url, mesaj) {
    document.getElementById('bkConfirmMesaj').textContent = mesaj;
    document.getElementById('bkConfirmLink').setAttribute('href', url);
    new bootstrap.Modal(document.getElementById('bkConfirmModal')).show();
    return false;
}
</script>
