<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
requireRole(['waiter', 'manager']);

$page_title = 'Antrean Pengantaran - Smart Warung';
include '../includes/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-800">Antrean Pengantaran Waiter</h1>
    <p class="text-sm text-slate-500">Daftar pesanan siap antar (auto-refresh tiap 4 detik)</p>
</div>

<div id="waiter-queue-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <p class="text-sm text-slate-400">Memuat antrean...</p>
</div>

<script>
const currentUserId = <?= (int)$_SESSION['user_id']; ?>;

function updateDeliveryStatus(orderId, status) {
    fetch('../api/order_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ order_id: orderId, status: status })
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'success') {
            loadWaiterQueue();
        } else {
            alert(res.message || 'Gagal memperbarui status.');
        }
    });
}

function loadWaiterQueue() {
    const container = document.getElementById('waiter-queue-container');
    if (!container) return;

    fetch('../api/waiter_queue.php')
        .then(res => res.json())
        .then(res => {
            if (res.status !== 'success') return;
            if (res.data.length === 0) {
                container.innerHTML = '<div class="col-span-full bg-white p-8 rounded-2xl border border-slate-200 text-center text-slate-400">Belum ada pesanan siap antar.</div>';
                return;
            }

            container.innerHTML = res.data.map(order => {
                const isDelivering = order.order_status === 'delivering';
                let actionHtml = '';

                if (!isDelivering) {
                    actionHtml = `<button onclick="updateDeliveryStatus(${order.id}, 'delivering')" class="w-full py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-semibold">Ambil Pesanan</button>`;
                } else if (parseInt(order.waiter_id) === currentUserId) {
                    actionHtml = `<button onclick="updateDeliveryStatus(${order.id}, 'completed')" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">Telah Diantar</button>`;
                } else {
                    actionHtml = `<div class="text-xs text-center py-2 bg-slate-100 rounded-lg text-slate-600">Diantar oleh ${order.waiter_name || 'waiter lain'}</div>`;
                }

                return `
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                        <div class="mb-4">
                            <div class="flex justify-between items-start">
                                <span class="text-2xl font-bold text-slate-800">Meja ${order.table_number}</span>
                                <span class="text-xs px-2.5 py-1 rounded-full font-semibold ${isDelivering ? 'bg-teal-100 text-teal-800' : 'bg-emerald-100 text-emerald-800'}">
                                    ${isDelivering ? 'Sedang Diantar' : 'Siap Antar'}
                                </span>
                            </div>
                            <p class="text-sm text-slate-600 mt-2">Pelanggan: <strong>${order.customer_name}</strong></p>
                            <p class="text-xs text-slate-400">${order.order_number}</p>
                        </div>
                        ${actionHtml}
                    </div>
                `;
            }).join('');
        });
}

document.addEventListener('DOMContentLoaded', () => {
    loadWaiterQueue();
    setInterval(loadWaiterQueue, 4000);
});
</script>

<?php include '../includes/footer.php'; ?>