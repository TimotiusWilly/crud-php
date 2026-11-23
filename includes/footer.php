    </main> <!-- Akhir .app-main -->
</div> <!-- Akhir .app-wrapper -->

<!-- Vanilla JavaScript (Murni Tanpa Framework) -->
<script src="assets/js/main.js?v=<?= time(); ?>"></script>
<script>
// Embedded Instant Live Search (Bypass Browser Cache)
(function() {
    function initLiveSearch() {
        var searchInput = document.getElementById('topbarSearchInput');
        var searchClear = document.getElementById('topbarSearchClear');
        var tableBody = document.querySelector('.custom-table tbody');

        if (!searchInput) return;

        function filterTable() {
            var query = searchInput.value.trim().toLowerCase();
            if (searchClear) {
                searchClear.style.display = searchInput.value.length > 0 ? 'flex' : 'none';
            }

            if (!tableBody) return;

            var rows = tableBody.querySelectorAll('tr:not(.live-search-empty-row)');
            var visibleCount = 0;

            rows.forEach(function(row) {
                if (row.classList.contains('initial-empty-row')) {
                    row.style.display = query === '' ? '' : 'none';
                    return;
                }
                var dataSearch = (row.getAttribute('data-search') || '').toLowerCase();
                var textContent = row.textContent.toLowerCase();

                if (query === '' || dataSearch.indexOf(query) !== -1 || textContent.indexOf(query) !== -1) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            var emptyRow = tableBody.querySelector('.live-search-empty-row');
            if (visibleCount === 0 && query !== '') {
                if (!emptyRow) {
                    emptyRow = document.createElement('tr');
                    emptyRow.className = 'live-search-empty-row';
                    var thead = tableBody.closest('table') ? tableBody.closest('table').querySelector('thead') : null;
                    var colSpan = thead ? thead.querySelectorAll('th').length : 5;
                    emptyRow.innerHTML = '<td colspan="' + colSpan + '" style="text-align: center; padding: 40px 16px; color: #64748b;">Tidak ditemukan data yang cocok dengan kata kunci <strong class="keyword-highlight">"' + searchInput.value.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '"</strong>.</td>';
                    tableBody.appendChild(emptyRow);
                } else {
                    emptyRow.style.display = '';
                    var hl = emptyRow.querySelector('.keyword-highlight');
                    if (hl) hl.textContent = '"' + searchInput.value + '"';
                }
            } else if (emptyRow) {
                emptyRow.style.display = 'none';
            }
        }

        searchInput.addEventListener('input', filterTable);
        searchInput.addEventListener('keyup', filterTable);

        if (searchClear) {
            searchClear.addEventListener('click', function(e) {
                if (tableBody) {
                    e.preventDefault();
                    searchInput.value = '';
                    filterTable();
                    searchInput.focus();
                    if (window.location.search.indexOf('search=') !== -1) {
                        var cleanUrl = window.location.pathname + (window.location.search.replace(/[?&]search=[^&]*/, '').replace(/^&/, '?') || '');
                        window.history.replaceState({}, '', cleanUrl);
                    }
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLiveSearch);
    } else {
        initLiveSearch();
    }
})();
</script>
</body>
</html>
