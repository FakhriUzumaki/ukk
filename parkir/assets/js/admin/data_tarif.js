    // Modal Tambah
        function openTambahModal() {
            document.getElementById('modalTambah').classList.add('active');
        }
        
        function closeTambahModal() {
            document.getElementById('modalTambah').classList.remove('active');
        }
        
        // Modal Edit
        function openEditModal(id, tarif, maksimal, mulai, sampai, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_tarif').value = tarif;
            document.getElementById('edit_maksimal').value = maksimal ? maksimal : '';
            document.getElementById('edit_mulai').value = mulai;
            document.getElementById('edit_sampai').value = sampai ? sampai : '';
            document.getElementById('edit_status').value = status;
            document.getElementById('modalEdit').classList.add('active');
        }
        
        function closeEditModal() {
            document.getElementById('modalEdit').classList.remove('active');
        }
        
        // Filter tabel
        function filterTable() {
            let input = document.getElementById('searchInput').value.toLowerCase();
            let filterJenis = document.getElementById('filterJenis').value.toLowerCase();
            let filterStatus = document.getElementById('filterStatus').value.toLowerCase();
            let table = document.getElementById('dataTable');
            let rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                let row = rows[i];
                if (row.cells.length > 1) {
                    let jenis = row.cells[1]?.textContent.toLowerCase() || '';
                    let status = row.cells[5]?.textContent.toLowerCase() || '';
                    let tarifText = row.cells[2]?.textContent.toLowerCase() || '';
                    let text = jenis + ' ' + tarifText;
                    
                    let matchJenis = !filterJenis || jenis.includes(filterJenis);
                    let matchStatus = !filterStatus || status.includes(filterStatus);
                    let matchSearch = !input || text.includes(input);
                    
                    if (matchJenis && matchStatus && matchSearch) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                }
            }
        }
        
        // Tutup modal jika klik di luar
        window.onclick = function(event) {
            if (event.target == document.getElementById('modalTambah')) {
                closeTambahModal();
            }
            if (event.target == document.getElementById('modalEdit')) {
                closeEditModal();
            }
        }