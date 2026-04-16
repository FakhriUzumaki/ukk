  
        // Modal Tambah
        function openTambahModal() {
            document.getElementById('modalTambah').classList.add('active');
        }
        
        function closeTambahModal() {
            document.getElementById('modalTambah').classList.remove('active');
        }
        
        // Modal Edit
        function openEditModal(id, kode, nama, lokasi, kapasitas, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_kode').value = kode;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_lokasi').value = lokasi ? lokasi : '';
            document.getElementById('edit_kapasitas').value = kapasitas;
            document.getElementById('edit_status').value = status;
            document.getElementById('modalEdit').classList.add('active');
        }
        
        function closeEditModal() {
            document.getElementById('modalEdit').classList.remove('active');
        }
        
        // Pencarian tabel
        function searchTable() {
            let input = document.getElementById('searchInput').value.toLowerCase();
            let table = document.getElementById('dataTable');
            let rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                let row = rows[i];
                if (row.cells.length > 1) {
                    let kode = row.cells[1]?.textContent.toLowerCase() || '';
                    let nama = row.cells[2]?.textContent.toLowerCase() || '';
                    let lokasi = row.cells[3]?.textContent.toLowerCase() || '';
                    
                    if (kode.includes(input) || nama.includes(input) || lokasi.includes(input)) {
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
    