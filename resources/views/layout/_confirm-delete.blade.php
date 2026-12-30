<div class="modal fade" id="modalConfirmDelete" tabindex="-1" aria-labelledby="modalConfirmDeleteTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-body text-center px-4 py-5">
        <div class="avatar avatar-lg mx-auto mb-3">
          <span class="avatar-initial rounded-circle bg-label-danger">
            <i class="icon-base bx bx-trash icon-lg"></i>
          </span>
        </div>
        <h4 class="mb-2" id="modalConfirmDeleteTitle">Confirmer la suppression</h4>
        <p class="mb-1" id="modalConfirmDeleteMessage">Voulez-vous vraiment supprimer cet élément ?</p>
        <p class="text-body-secondary mb-4">Cette action est irréversible.</p>
        <div class="d-flex justify-content-center gap-2">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-danger" id="modalConfirmDeleteSubmit">
            <i class="icon-base bx bx-trash me-1"></i>Supprimer
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('modalConfirmDelete');
    if (!modalEl || !window.bootstrap) {
      return;
    }

    var modal = new bootstrap.Modal(modalEl);
    var pendingForm = null;
    var titleEl = document.getElementById('modalConfirmDeleteTitle');
    var messageEl = document.getElementById('modalConfirmDeleteMessage');
    var submitBtn = document.getElementById('modalConfirmDeleteSubmit');

    document.querySelectorAll('form[data-confirm-delete]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        if (form.dataset.confirmed === '1') {
          return;
        }

        event.preventDefault();
        pendingForm = form;
        titleEl.textContent = form.getAttribute('data-confirm-title') || 'Confirmer la suppression';
        messageEl.textContent = form.getAttribute('data-confirm-message') || 'Voulez-vous vraiment supprimer cet élément ?';
        modal.show();
      });
    });

    submitBtn.addEventListener('click', function () {
      if (!pendingForm) {
        return;
      }

      pendingForm.dataset.confirmed = '1';
      modal.hide();
      pendingForm.submit();
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
      pendingForm = null;
    });
  });
</script>
