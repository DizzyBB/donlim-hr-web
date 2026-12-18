export async function callLivewire(wireId, method, ...params) {
    const comp = window.Livewire?.find?.(wireId);
    if (!comp) {
        throw new Error('Koneksi Livewire tidak tersedia. Muat ulang halaman lalu coba lagi.');
    }
    return await comp.call(method, ...params);
}
