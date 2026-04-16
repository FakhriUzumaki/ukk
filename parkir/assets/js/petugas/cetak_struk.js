        // Auto print saat halaman dibuka
        window.onload = function() {
            // Memberi sedikit delay agar tampilan sudah siap
            setTimeout(function() {
                window.print();
            }, 500);
        }