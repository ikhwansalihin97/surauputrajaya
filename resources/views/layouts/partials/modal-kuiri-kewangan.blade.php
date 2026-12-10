@php
    $textareaId = $modalId . '_catatan';
    $errorBoxId = $modalId . '_error_box';
    $formId = $modalId . '_form';
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $title }}
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="{{ $formId }}" action="{{ $action }}" method="POST" novalidate>
                @csrf
                <div class="modal-body p-3">
                    <div id="{{ $errorBoxId }}" class="alert alert-danger py-2 small mb-2 {{ $errors->has('catatan') ? '' : 'd-none' }}">
                        <i class="fa-solid fa-circle-exclamation me-1"></i>
                        <span class="kuiri-error-text">{{ $errors->first('catatan') ?: 'Sila nyatakan catatan sebab kuiri sebelum menghantar.' }}</span>
                    </div>
                    <p class="small text-muted mb-2">{!! $description !!}</p>
                    <textarea id="{{ $textareaId }}"
                              name="catatan"
                              class="form-control @error('catatan') is-invalid @enderror"
                              rows="4"
                              placeholder="{{ $placeholder }}">{{ old('catatan') }}</textarea>
                    <div class="invalid-feedback">
                        {{ $errors->first('catatan') ?: 'Catatan kuiri wajib diisi sebelum menghantar.' }}
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold">
                        <i class="fa-solid fa-paper-plane me-1"></i> {{ $submitLabel }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById(@json($modalId));
    const formEl = document.getElementById(@json($formId));
    const textareaEl = document.getElementById(@json($textareaId));
    const errorBoxEl = document.getElementById(@json($errorBoxId));

    if (formEl && textareaEl && errorBoxEl) {
        formEl.addEventListener('submit', function (e) {
            if (textareaEl.value.trim() === '') {
                e.preventDefault();
                textareaEl.classList.add('is-invalid');
                errorBoxEl.classList.remove('d-none');
                textareaEl.focus();
            }
        });

        textareaEl.addEventListener('input', function () {
            if (textareaEl.value.trim() !== '') {
                textareaEl.classList.remove('is-invalid');
                errorBoxEl.classList.add('d-none');
            }
        });
    }

    @if($errors->has('catatan'))
        const bukaModalKuiri = function () {
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                return true;
            }
            return false;
        };
        if (!bukaModalKuiri()) {
            window.addEventListener('load', bukaModalKuiri, { once: true });
        }
    @endif
});
</script>
