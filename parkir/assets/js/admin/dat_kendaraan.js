        function openTambahModal() {
            document.getElementById('modalTambah').classList.add('active');
        }
        
        function closeTambahModal() {
            document.getElementById('modalTambah').classList.remove('active');
        }
        
        function openEditModal(id, nama, deskripsi) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_deskripsi').value = deskripsi ? deskripsi : '';
            document.getElementById('modalEdit').classList.add('active');
        }
        
        function closeEditModal() {
            document.getElementById('modalEdit').classList.remove('active');
        }
        
        window.onclick = function(event) {
            if (event.target == document.getElementById('modalTambah')) {
                closeTambahModal();
            }
            if (event.target == document.getElementById('modalEdit')) {
                closeEditModal();
            }
        }