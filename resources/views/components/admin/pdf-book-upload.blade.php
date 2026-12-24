@props([
  'existingPdf' => null,
  'existingPageCount' => null,
])

<div class="form-group" style="border:1px dashed var(--border-color); border-radius:8px; padding:18px; background:#fafafc; margin-top:16px;" data-admin-pdf-uploader>
  <label class="form-label" for="pdf_file" style="display:flex; align-items:center; gap:8px;">
    <i class="fa-solid fa-file-pdf" style="color:#dc2626;"></i>
    <span>Magazine Issue PDF (Auto-Converts to Interactive Flipbook)</span>
  </label>

  @if($existingPdf)
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; background:#fff; border:1px solid var(--border-color); border-radius:6px; padding:10px 14px; margin-bottom:12px;">
      <div style="display:flex; align-items:center; gap:10px;">
        <i class="fa-solid fa-book-open" style="color:var(--primary);"></i>
        <div>
          <a href="{{ $existingPdf }}" target="_blank" style="font-size:13px; font-weight:700; color:var(--text-dark); text-decoration:underline;">
            {{ basename($existingPdf) }}
          </a>
          @if($existingPageCount)
            <span class="badge badge-info" style="margin-left:8px;">{{ $existingPageCount }} Pages Ready</span>
          @endif
        </div>
      </div>
      <label style="display:flex; align-items:center; gap:6px; font-size:12px; color:#dc2626; cursor:pointer; font-weight:600;">
        <input type="checkbox" name="remove_pdf_file" value="1" style="accent-color:#dc2626;">
        <span>Remove PDF</span>
      </label>
    </div>
  @endif

  <input type="file" id="pdf_file" name="pdf_file" accept="application/pdf" class="form-control" data-pdf-file-input>
  <input type="hidden" name="detected_page_count" value="{{ old('detected_page_count', $existingPageCount) }}" data-pdf-page-count>
  <input type="hidden" name="generated_cover_data" value="" data-pdf-generated-cover>

  <div class="form-text">
    Upload your magazine PDF (up to 50 MB). Every page is rendered directly into the 3D flipping magazine book, and Page 1 automatically becomes the cover artwork if no separate cover image is uploaded.
  </div>

  <div data-pdf-preview-box style="display:none; margin-top:14px; padding:12px; background:#fff; border:1px solid var(--border-color); border-radius:6px;">
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
      <strong style="font-size:12px; color:#15803d;" data-pdf-status>Reading PDF...</strong>
      <span style="font-size:11px; color:var(--text-muted);">Live Page 1 &amp; Spread Preview</span>
    </div>
    <div data-pdf-thumbs style="display:flex; gap:10px; overflow-x:auto; padding-bottom:4px;"></div>
  </div>
</div>

@once
  @push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
      (function () {
        if (window.pdfjsLib) {
          window.pdfjsLib.GlobalWorkerOptions.workerSrc =
            'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }

        function bindPdfUploader(root) {
          if (!root || root.dataset.bound === '1') return;
          root.dataset.bound = '1';

          const input = root.querySelector('[data-pdf-file-input]');
          const countInput = root.querySelector('[data-pdf-page-count]');
          const coverInput = root.querySelector('[data-pdf-generated-cover]');
          const previewBox = root.querySelector('[data-pdf-preview-box]');
          const statusEl = root.querySelector('[data-pdf-status]');
          const thumbsEl = root.querySelector('[data-pdf-thumbs]');

          if (!input) return;

          input.addEventListener('change', async function () {
            const file = input.files && input.files[0];
            if (!file) return;

            previewBox.style.display = 'block';
            statusEl.textContent = 'Converting PDF pages into book preview...';
            thumbsEl.innerHTML = '';

            if (!window.pdfjsLib) {
              statusEl.textContent = 'PDF selected (' + file.name + '). Ready to upload and convert on save.';
              return;
            }
            if (!window.pdfjsLib.GlobalWorkerOptions.workerSrc) {
              window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            }

            try {
              const buffer = await file.arrayBuffer();
              const pdf = await window.pdfjsLib.getDocument({ data: buffer }).promise;
              const numPages = pdf.numPages;
              countInput.value = String(numPages);
              statusEl.textContent = 'Ready: ' + numPages + ' page' + (numPages === 1 ? '' : 's') + ' converted for flipbook.';

              const previewCount = Math.min(numPages, 4);
              for (let p = 1; p <= previewCount; p++) {
                const page = await pdf.getPage(p);
                const viewport = page.getViewport({ scale: p === 1 ? 0.9 : 0.4 });
                const canvas = document.createElement('canvas');
                canvas.width = viewport.width;
                canvas.height = viewport.height;
                await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;

                if (p === 1 && coverInput) {
                  try {
                    coverInput.value = canvas.toDataURL('image/jpeg', 0.85);
                  } catch (e) {}
                }

                const thumb = document.createElement('img');
                thumb.src = canvas.toDataURL('image/jpeg', 0.78);
                thumb.alt = 'PDF Page ' + p;
                thumb.style.height = '112px';
                thumb.style.width = 'auto';
                thumb.style.borderRadius = '4px';
                thumb.style.border = '1px solid #d4d4d8';
                thumb.style.boxShadow = '0 4px 10px rgba(0,0,0,0.08)';
                thumbsEl.appendChild(thumb);
              }
            } catch (err) {
              statusEl.textContent = 'PDF selected (' + file.name + '). Will convert cleanly upon saving.';
            }
          });
        }

        function initAllPdfUploaders() {
          document.querySelectorAll('[data-admin-pdf-uploader]').forEach(bindPdfUploader);
        }

        document.addEventListener('DOMContentLoaded', initAllPdfUploaders);
        document.addEventListener('admin:page-loaded', initAllPdfUploaders);
        initAllPdfUploaders();
      })();
    </script>
  @endpush
@endonce
