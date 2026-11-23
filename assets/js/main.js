/**
 * MANAJEMEN STOK AKUN GAME - VANILLA JAVASCRIPT (SIMPLE & RINGAN)
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Sidebar Toggle untuk Tampilan Mobile
  const toggleBtn = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('appSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');

  if (toggleBtn && sidebar && backdrop) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.toggle('show');
      backdrop.classList.toggle('show');
    });

    backdrop.addEventListener('click', function () {
      sidebar.classList.remove('show');
      backdrop.classList.remove('show');
    });
  }

  // 2. Auto-close flash alert setelah 5 detik
  const flashAlert = document.getElementById('flashAlert');
  if (flashAlert) {
    setTimeout(function () {
      flashAlert.style.transition = 'opacity 0.5s ease';
      flashAlert.style.opacity = '0';
      setTimeout(function () {
        flashAlert.remove();
      }, 500);
    }, 5000);
  }

  // 3. Konfirmasi Tombol Aksi (Hapus & Batal)
  const deleteButtons = document.querySelectorAll('.btn-confirm-delete');
  deleteButtons.forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      const msg = this.getAttribute('data-confirm-msg') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
      if (!confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // 4. Instant Live Search (Ketik langsung muncul tanpa enter, case-insensitive)
  const searchInput = document.getElementById('topbarSearchInput');
  const searchClear = document.getElementById('topbarSearchClear');
  const tableBody = document.querySelector('.custom-table tbody');

  if (searchInput) {
    function filterTableRows() {
      const query = searchInput.value.trim().toLowerCase();

      // Atur tombol clear
      if (searchClear) {
        searchClear.style.display = searchInput.value.length > 0 ? 'flex' : 'none';
      }

      if (!tableBody) return;

      const rows = tableBody.querySelectorAll('tr:not(.live-search-empty-row)');
      let visibleCount = 0;

      rows.forEach(function (row) {
        if (row.classList.contains('initial-empty-row')) {
          row.style.display = query === '' ? '' : 'none';
          return;
        }

        const dataSearch = (row.getAttribute('data-search') || '').toLowerCase();
        const textContent = row.textContent.toLowerCase();

        if (query === '' || dataSearch.includes(query) || textContent.includes(query)) {
          row.style.display = '';
          visibleCount++;
        } else {
          row.style.display = 'none';
        }
      });

      // Tampilkan feedback jika data tidak ditemukan saat live filter
      let emptyRow = tableBody.querySelector('.live-search-empty-row');
      if (visibleCount === 0 && query !== '') {
        if (!emptyRow) {
          emptyRow = document.createElement('tr');
          emptyRow.className = 'live-search-empty-row';
          const thead = tableBody.closest('table')?.querySelector('thead');
          const colSpan = thead ? thead.querySelectorAll('th').length : 5;
          emptyRow.innerHTML = `
            <td colspan="${colSpan}" style="text-align: center; padding: 40px 16px; color: #64748b;">
              Tidak ditemukan data yang cocok dengan kata kunci <strong class="keyword-highlight">"${escapeHtml(searchInput.value)}"</strong>.
            </td>
          `;
          tableBody.appendChild(emptyRow);
        } else {
          emptyRow.style.display = '';
          const hl = emptyRow.querySelector('.keyword-highlight');
          if (hl) hl.textContent = `"${searchInput.value}"`;
        }
      } else if (emptyRow) {
        emptyRow.style.display = 'none';
      }
    }

    function escapeHtml(str) {
      return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Filter langsung saat mengetik
    searchInput.addEventListener('input', filterTableRows);
    searchInput.addEventListener('keyup', filterTableRows);

    if (searchClear) {
      searchClear.addEventListener('click', function (e) {
        if (tableBody) {
          e.preventDefault();
          searchInput.value = '';
          filterTableRows();
          searchInput.focus();
          if (window.location.search.includes('search=')) {
            const url = new URL(window.location.href);
            url.searchParams.delete('search');
            window.history.replaceState({}, '', url.toString());
          }
        }
      });
    }

    // Jalankan filter jika saat reload ada nilai awal di input
    if (searchInput.value.trim().length > 0 && tableBody) {
      filterTableRows();
    }
  }
});

// Format Rupiah di JS
function formatRupiahJS(angka) {
  const isNeg = angka < 0;
  const abs = Math.abs(Math.round(angka));
  const formatted = abs.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  return (isNeg ? '- Rp ' : 'Rp ') + formatted;
}
