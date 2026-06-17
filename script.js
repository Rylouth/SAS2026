// langsung scroll ke struk abis transaksi
window.onload = () => {
    const struk = document.querySelector('.struk');
    if (struk) struk.scrollIntoView({ behavior: 'smooth' });
};

// kapitalisasi voucher
document.querySelector('input[name="voucher"]')
    ?.addEventListener('input', e => e.target.value = e.target.value.toUpperCase());
