   
        // Modal Tambah
        function openTambahModal() {
            document.getElementById('modalTambah').classList.add('active');
        }
        
        function closeTambahModal() {
            document.getElementById('modalTambah').classList.remove('active');
        }
        
        // Modal Edit
        function openEditModal(id, username, nama, role, telp, email, alamat) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_role').value = role;
            document.getElementById('edit_telp').value = telp ? telp : '';
            document.getElementById('edit_email').value = email ? email : '';
            document.getElementById('edit_alamat').value = alamat ? alamat : '';
            document.getElementById('modalEdit').classList.add('active');
        }
        
        function closeEditModal() {
            document.getElementById('modalEdit').classList.remove('active');
        }
        
        // Filter tabel
        function filterTable() {
            let input = document.getElementById('searchInput').value.toLowerCase();
            let filterRole = document.getElementById('filterRole').value.toLowerCase();
            let table = document.getElementById('dataTable');
            let rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                let row = rows[i];
                if (row.cells.length > 1) {
                    let username = row.cells[1]?.textContent.toLowerCase() || '';
                    let nama = row.cells[2]?.textContent.toLowerCase() || '';
                    let role = row.cells[3]?.textContent.toLowerCase() || '';
                    let text = username + ' ' + nama;
                    
                    let matchRole = !filterRole || role.includes(filterRole);
                    let matchSearch = !input || text.includes(input);
                    
                    if (matchRole && matchSearch) {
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
    