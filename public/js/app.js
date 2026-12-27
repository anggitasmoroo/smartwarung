function loadKitchenQueue() {
    const container = document.getElementById('queue-container');
    if (!container) return; // Berhenti jika bukan di halaman dapur

    fetch('../api/kitchen_queue.php')
        .then(res => res.json())
        .then(res => {
            if (res.status !== 'success') return;

            if (res.data.length === 0) {
                container.innerHTML = '<p>Belum ada pesanan masuk.</p>';
                return;
            }

            let html = '';
            res.data.forEach(order => {
                let itemsHtml = order.items.map(item => 
                    `<li>${item.quantity}x ${item.menu_name_snapshot} ${item.notes ? `(${item.notes})` : ''}</li>`
                ).join('');

                html += `
                    <div class="order-card" style="border:1px solid #ccc; padding:12px; margin-bottom:10px; border-radius:8px;">
                        <h4>${order.order_number} - Meja ${order.table_number} (${order.customer_name})</h4>
                        <p>Status: <strong>${order.order_status}</strong></p>
                        <ul>${itemsHtml}</ul>
                    </div>
                `;
            });
            container.innerHTML = html;
        })
        .catch(err => console.error('Gagal memuat antrean:', err));
}

// Jalankan pertama kali saat halaman dibuka, lalu ulangi tiap 4 detik
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('queue-container')) {
        loadKitchenQueue();
        setInterval(loadKitchenQueue, 4000);
    }
});