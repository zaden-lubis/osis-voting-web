/**
 * JAVASCRIPT UNTUK PEMBARUAN HASIL
 * Script ini hanya berjalan pada halaman yang memiliki #resultsGrid.
 */
document.addEventListener('DOMContentLoaded', () => {
    const resultsGrid = document.querySelector('#resultsGrid[data-results-url]');

    // Halaman selain hasil voting tidak membutuhkan polling hasil.
    if (!resultsGrid) return;

    const totalVotesElement = document.querySelector('#totalVotes');
    const lastUpdatedElement = document.querySelector('#lastUpdated');
    const resultsUrl = resultsGrid.dataset.resultsUrl;

    async function refreshResults() {
        try {
            // Meminta data JSON terbaru dari PHP tanpa memuat ulang halaman.
            const response = await fetch(`${resultsUrl}?_=${Date.now()}`, {
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error('Server tidak memberikan respons yang berhasil.');
            }

            const data = await response.json();
            if (!data.ok) return;

            if (totalVotesElement) {
                totalVotesElement.textContent = data.total;
            }

            // Cari kartu memakai ID kandidat, lalu ubah angka dan panjang grafik.
            data.results.forEach((result) => {
                const card = resultsGrid.querySelector(
                    `[data-candidate-id="${result.id}"]`
                );

                if (!card) return;

                card.querySelector('[data-votes]').textContent = result.votes;
                card.querySelector('[data-percent]').textContent = `${result.percent}%`;
                card.querySelector('.bar span').style.width = `${result.percent}%`;
            });

            if (lastUpdatedElement) {
                const time = new Date(data.updated_at).toLocaleTimeString('id-ID');
                lastUpdatedElement.textContent = `terakhir diperbarui ${time}`;
            }
        } catch (error) {
            if (lastUpdatedElement) {
                lastUpdatedElement.textContent = 'gagal memperbarui, mencoba lagi...';
            }
            console.error('Pembaruan hasil gagal:', error);
        }
    }

    // Ambil hasil saat halaman dibuka, lalu perbarui setiap 3 detik.
    refreshResults();
    setInterval(refreshResults, 3000);
});
