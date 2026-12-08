/**
 * ========================================
 * SMK BHINA KARYA KARANGANYAR
 * JavaScript Modular
 * ========================================
 */

// ============================================
// 1. NAVBAR - HAMBURGER MENU (Mobile)
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.getElementById('hamburger');
    const navLinks = document.querySelector('.nav-links');

    if (hamburger) {
        hamburger.addEventListener('click', function() {
            navLinks.classList.toggle('active');
        });
    }

    document.querySelectorAll('.nav-links a').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 768) {
                navLinks.classList.remove('active');
            }
        });
    });
});

// ============================================
// 2. CHATBOT - FLOATING POPUP
// ============================================
const Chatbot = {
    chatBox: null,
    chatInput: null,
    chatSend: null,
    chatFloatBtn: null,
    chatPopup: null,
    chatPopupClose: null,

    knowledgeBase: {
        'spmb': 'Pendaftaran SPMB tahun ajaran 2026/2027 sudah dibuka! Daftar melalui linktr.ee/pmbbhinakarya atau isi formulir di halaman SPMB kami.',
        'ppdb': 'Pendaftaran SPMB tahun ajaran 2026/2027 sudah dibuka! Daftar melalui linktr.ee/pmbbhinakarya atau isi formulir di halaman SPMB kami.',
        'pendaftaran': 'Pendaftaran SPMB tahun ajaran 2026/2027 sudah dibuka! Daftar melalui linktr.ee/pmbbhinakarya atau isi formulir di halaman SPMB kami.',
        'daftar': 'Pendaftaran SPMB tahun ajaran 2026/2027 sudah dibuka! Daftar melalui linktr.ee/pmbbhinakarya atau isi formulir di halaman SPMB kami.',
        'jurusan': 'Kami memiliki 3 program keahlian: Teknik Pemesinan, Teknik Kendaraan Ringan, dan Pengembangan Perangkat Lunak & Gim (PPLG).',
        'pemesinan': 'Teknik Pemesinan belajar CNC, CAD/CAM, manufaktur, otomasi industri. Prospek kerja: Operator CNC, Teknisi Mesin, Quality Control.',
        'mesin': 'Teknik Pemesinan belajar CNC, CAD/CAM, manufaktur, otomasi industri. Prospek kerja: Operator CNC, Teknisi Mesin, Quality Control.',
        'tkr': 'Teknik Kendaraan Ringan belajar otomotif, kelistrikan kendaraan, sistem rem, suspensi. Prospek kerja: Teknisi Otomotif, Mekanik.',
        'otomotif': 'Teknik Kendaraan Ringan belajar otomotif, kelistrikan kendaraan, sistem rem, suspensi. Prospek kerja: Teknisi Otomotif, Mekanik.',
        'kendaraan': 'Teknik Kendaraan Ringan belajar otomotif, kelistrikan kendaraan, sistem rem, suspensi. Prospek kerja: Teknisi Otomotif, Mekanik.',
        'pplg': 'PPLG (Pengembangan Perangkat Lunak & Gim) belajar web development, mobile apps, game development, UI/UX. Prospek kerja: Web Developer, Game Developer.',
        'komputer': 'PPLG (Pengembangan Perangkat Lunak & Gim) belajar web development, mobile apps, game development, UI/UX. Prospek kerja: Web Developer, Game Developer.',
        'gim': 'PPLG (Pengembangan Perangkat Lunak & Gim) belajar web development, mobile apps, game development, UI/UX. Prospek kerja: Web Developer, Game Developer.',
        'prestasi': 'SMK Bhina Karya meraih Juara 1 Cerdas Cermat, Juara 1 Basket Ball, Juara 1 Lomba Design, dan berbagai penghargaan lainnya. Akreditasi A Unggulan!',
        'bkk': 'BKK (Bursa Kerja Khusus) kami menyalurkan lulusan ke 30+ mitra industri. 95% lulusan terserap kerja dalam 6 bulan.',
        'lowongan': 'Lihat halaman BKK untuk daftar lowongan terbaru dari mitra industri kami.',
        'kerja': 'Lihat halaman BKK untuk daftar lowongan terbaru dari mitra industri kami.',
        'produk': 'Produk BLUD kami: Jasa Pemesinan CNC, Jasa Servis Kendaraan, Robot & Arduino Kit, Jasa Pembuatan Website, Game Edukasi, dan Jasa Desain Grafis.',
        'blud': 'Produk BLUD kami: Jasa Pemesinan CNC, Jasa Servis Kendaraan, Robot & Arduino Kit, Jasa Pembuatan Website, Game Edukasi, dan Jasa Desain Grafis.',
        'teaching factory': 'Teaching Factory BKKA menghasilkan produk nyata: pemesinan CNC, servis kendaraan, website, game, dan desain grafis.',
        'tefa': 'Teaching Factory BKKA menghasilkan produk nyata: pemesinan CNC, servis kendaraan, website, game, dan desain grafis.',
        'fasilitas': 'Fasilitas kami: Bengkel Sekolah, Lab Bahasa, Perpustakaan, Lab Komputer, Lapangan Olahraga, dan Mushola.',
        'eskul': 'Ekstrakurikuler: Arduino & IoT, Karawitan, Futsal, dan Pramuka.',
        'ekstrakurikuler': 'Ekstrakurikuler: Arduino & IoT, Karawitan, Futsal, dan Pramuka.',
        'alamat': 'SMK Bhina Karya Karanganyar berlokasi di Jl. Kapten Mulyadi, Cangakan, Karanganyar, Jawa Tengah.',
        'lokasi': 'SMK Bhina Karya Karanganyar berlokasi di Jl. Kapten Mulyadi, Cangakan, Karanganyar, Jawa Tengah.',
        'kontak': 'Hubungi kami: Telp 0271-495714, Email bhinakaryasmk@gmail.com. Atau kunjungi langsung di Jl. Kapten Mulyadi, Cangakan, Karanganyar.',
        'telepon': 'Nomor telepon kami: 0271-495714',
        'email': 'Email kami: bhinakaryasmk@gmail.com',
        'biaya': 'SMK Bhina Karya tidak memungut uang pangkat sesuai kebijakan pemerintah. Untuk info biaya lainnya silakan hubungi bagian administrasi.',
        'uang sekolah': 'SMK Bhina Karya tidak memungut uang pangkat sesuai kebijakan pemerintah. Untuk info biaya lainnya silakan hubungi bagian administrasi.',
        'chatbot': 'Saya adalah asisten virtual SMK Bhina Karya Karanganyar. Saya bisa membantu info tentang SPMB, jurusan, fasilitas, prestasi, BKK, dan produk.',
        'halo': 'Halo! Selamat datang di SMK Bhina Karya Karanganyar. Ada yang bisa saya bantu?',
        'hai': 'Halo! Selamat datang di SMK Bhina Karya Karanganyar. Ada yang bisa saya bantu?',
        'help': 'Saya bisa membantu info tentang: SPMB, jurusan (Pemesinan, TKR, PPLG), fasilitas, prestasi, BKK, produk BLUD, dan kontak sekolah.',
        'tolong': 'Saya bisa membantu info tentang: SPMB, jurusan (Pemesinan, TKR, PPLG), fasilitas, prestasi, BKK, produk BLUD, dan kontak sekolah.',
        'default': 'Maaf, saya belum mengerti pertanyaan itu. Coba tanyakan tentang: SPMB, jurusan, fasilitas, prestasi, BKK, produk, atau kontak sekolah.'
    },

    init: function() {
        this.chatBox = document.getElementById('chatBox');
        this.chatInput = document.getElementById('chatInput');
        this.chatSend = document.getElementById('chatSend');
        this.chatFloatBtn = document.getElementById('chatFloatBtn');
        this.chatPopup = document.getElementById('chatPopup');
        this.chatPopupClose = document.getElementById('chatPopupClose');

        if (!this.chatBox || !this.chatInput || !this.chatSend) return;

        if (this.chatFloatBtn) {
            this.chatFloatBtn.addEventListener('click', () => {
                this.chatPopup.classList.toggle('active');
                if (this.chatPopup.classList.contains('active')) {
                    this.chatInput.focus();
                }
            });
        }

        if (this.chatPopupClose) {
            this.chatPopupClose.addEventListener('click', () => {
                this.chatPopup.classList.remove('active');
            });
        }

        this.chatSend.addEventListener('click', () => this.handleSend());
        this.chatInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') this.handleSend();
        });
    },

    getBotReply: function(userMessage) {
        const msg = userMessage.toLowerCase().trim();
        for (let [key, value] of Object.entries(this.knowledgeBase)) {
            if (msg.includes(key)) return value;
        }
        return this.knowledgeBase['default'];
    },

    addMessage: function(text, sender) {
        const div = document.createElement('div');
        div.className = `chat-msg ${sender}`;
        div.textContent = text;
        this.chatBox.appendChild(div);
        this.chatBox.scrollTop = this.chatBox.scrollHeight;
    },

    handleSend: function() {
        const userText = this.chatInput.value.trim();
        if (userText === '') return;

        this.addMessage(userText, 'user');
        this.chatInput.value = '';
        this.chatInput.disabled = true;

        const loadingMsg = document.createElement('div');
        loadingMsg.className = 'chat-msg bot';
        loadingMsg.textContent = 'Mengetik...';
        this.chatBox.appendChild(loadingMsg);
        this.chatBox.scrollTop = this.chatBox.scrollHeight;

        setTimeout(() => {
            this.chatBox.removeChild(loadingMsg);
            const reply = this.getBotReply(userText);
            this.addMessage(reply, 'bot');
            this.chatInput.disabled = false;
            this.chatInput.focus();
        }, 800);
    }
};

// ============================================
// 3. PPDB WIZARD - MULTI-STEP FORM
// ============================================
const PPDBWizard = {
    currentStep: 1,
    totalSteps: 6,

    nextStep: function() {
        if (this.currentStep < this.totalSteps) {
            this.goToStep(this.currentStep + 1);
        }
    },

    prevStep: function() {
        if (this.currentStep > 1) {
            this.goToStep(this.currentStep - 1);
        }
    },

    goToStep: function(step) {
        // Hide current step
        const current = document.getElementById('step' + this.currentStep);
        if (current) current.classList.remove('active');

        // Show new step
        this.currentStep = step;
        const next = document.getElementById('step' + step);
        if (next) next.classList.add('active');

        // Update stepper UI
        this.updateStepper();

        // Scroll to top of wizard
        const wizard = document.querySelector('.ppdb-wizard');
        if (wizard) {
            wizard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    },

    updateStepper: function() {
        const items = document.querySelectorAll('.step-item');
        const progress = document.getElementById('stepperProgress');

        items.forEach((item, index) => {
            const stepNum = index + 1;
            item.classList.remove('active', 'completed');

            if (stepNum === this.currentStep) {
                item.classList.add('active');
            } else if (stepNum < this.currentStep) {
                item.classList.add('completed');
                // Change circle to checkmark for completed steps
                item.querySelector('.step-circle').innerHTML = '<i class="fas fa-check"></i>';
            } else {
                // Reset circle number for future steps
                item.querySelector('.step-circle').textContent = stepNum;
            }
        });

        // Update progress bar
        if (progress) {
            const progressPercent = ((this.currentStep - 1) / (this.totalSteps - 1)) * 100;
            // Calculate width based on stepper width
            const stepper = document.getElementById('stepper');
            if (stepper) {
                const stepperWidth = stepper.offsetWidth - 80; // subtract padding
                const targetWidth = (progressPercent / 100) * stepperWidth;
                progress.style.width = targetWidth + 'px';
            }
        }
    },

    finish: function() {
        // Hide current step
        const current = document.getElementById('step' + this.currentStep);
        if (current) current.classList.remove('active');

        // Mark all steps as completed
        document.querySelectorAll('.step-item').forEach(item => {
            item.classList.remove('active');
            item.classList.add('completed');
            item.querySelector('.step-circle').innerHTML = '<i class="fas fa-check"></i>';
        });

        // Show completion screen
        const done = document.getElementById('stepDone');
        if (done) done.classList.add('active');

        // Fill progress bar to 100%
        const progress = document.getElementById('stepperProgress');
        if (progress) {
            const stepper = document.getElementById('stepper');
            if (stepper) {
                progress.style.width = (stepper.offsetWidth - 80) + 'px';
            }
        }

        // Scroll to top
        const wizard = document.querySelector('.ppdb-wizard');
        if (wizard) {
            wizard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
};

// ============================================
// 4. PEMESANAN PRODUK BLUD
// ============================================
const ProductOrderManager = {
    products: {
        'Jasa Pemesinan CNC': { price: 50000, label: 'Mulai Rp 50.000/pc', icon: 'fa-cog', cat: 'Teknik Pemesinan' },
        'Jasa Servis Kendaraan': { price: 75000, label: 'Mulai Rp 75.000', icon: 'fa-screwdriver-wrench', cat: 'Teknik Kendaraan Ringan' },
        'Robot & Arduino Kit': { price: 150000, label: 'Mulai Rp 150.000', icon: 'fa-robot', cat: 'PPLG & Robotika' },
        'Jasa Pembuatan Website': { price: 500000, label: 'Mulai Rp 500.000', icon: 'fa-laptop-code', cat: 'PPLG (Software Lab)' },
        'Game Edukasi': { price: 200000, label: 'Mulai Rp 200.000', icon: 'fa-gamepad', cat: 'PPLG (Game Dev)' },
        'Jasa Desain Grafis': { price: 50000, label: 'Mulai Rp 50.000', icon: 'fa-palette', cat: 'Desain & Kreatif' },
        'Proyek Custom / Khusus': { price: 0, label: 'Konsultasi Khusus', icon: 'fa-cube', cat: 'Custom Order' }
    },

    init: function() {
        if (!document.getElementById('produkOrderForm')) return;
        this.updateSummary();
        this.handleLayananChange();
    },

    formatRupiah: function(num) {
        if (!num || num <= 0) return 'Konsultasi Khusus';
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    },

    stepQty: function(delta) {
        const input = document.getElementById('orderJumlah');
        if (!input) return;
        let val = parseInt(input.value, 10) || 1;
        val += delta;
        if (val < 1) val = 1;
        input.value = val;
        this.updateSummary();
    },

    pilihProduk: function(nama, harga, label) {
        const select = document.getElementById('orderProduct');
        if (select) {
            select.value = nama;
        }
        this.updateSummary();

        const formSection = document.getElementById('form-pemesanan');
        if (formSection) {
            formSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        const formCard = document.getElementById('orderFormBox');
        if (formCard) {
            formCard.classList.remove('form-highlight');
            void formCard.offsetWidth;
            formCard.classList.add('form-highlight');
        }

        setTimeout(() => {
            const namaInput = document.getElementById('orderNama');
            if (namaInput) namaInput.focus();
        }, 500);
    },

    handleLayananChange: function() {
        const layananEl = document.getElementById('orderLayanan');
        if (!layananEl) return;
        const layanan = layananEl.value;
        const alamatGroup = document.getElementById('alamatGroup');
        const alamatLabel = document.querySelector('label[for="orderAlamat"]');

        if (alamatGroup) {
            if (layanan.includes('Ekspedisi') || layanan.includes('Tempat')) {
                alamatGroup.style.display = 'block';
                if (alamatLabel) alamatLabel.innerHTML = 'Alamat Pengiriman / Lokasi Pengerjaan <span class="required">*</span>';
            } else {
                if (alamatLabel) alamatLabel.innerHTML = 'Alamat / Keterangan Lokasi (Opsional)';
            }
        }
        this.updateSummary();
    },

    updateSummary: function() {
        const select = document.getElementById('orderProduct');
        const prodName = select ? select.value : '';
        const qtyInput = document.getElementById('orderJumlah');
        const qty = parseInt(qtyInput ? qtyInput.value : 1, 10) || 1;
        const layananSelect = document.getElementById('orderLayanan');
        const layanan = layananSelect ? layananSelect.value : 'Ambil di Bengkel Sekolah';

        const info = this.products[prodName];

        const summaryProdName = document.getElementById('summaryProdName');
        const summaryProdCat = document.getElementById('summaryProdCategory');
        const summaryProdIcon = document.getElementById('summaryProdIcon');
        const summaryUnitPrice = document.getElementById('summaryUnitPrice');
        const summaryQty = document.getElementById('summaryQty');
        const summaryLayanan = document.getElementById('summaryLayanan');
        const summaryTotalPrice = document.getElementById('summaryTotalPrice');

        if (info) {
            if (summaryProdName) summaryProdName.textContent = prodName;
            if (summaryProdCat) summaryProdCat.textContent = info.cat;
            if (summaryProdIcon) summaryProdIcon.innerHTML = '<i class="fas ' + info.icon + '"></i>';
            if (summaryUnitPrice) summaryUnitPrice.textContent = info.price > 0 ? this.formatRupiah(info.price) : 'Sesuai Spesifikasi';
            if (summaryQty) summaryQty.textContent = qty + ' unit/layanan';
            if (summaryLayanan) summaryLayanan.textContent = layanan;

            if (summaryTotalPrice) {
                if (info.price > 0) {
                    summaryTotalPrice.textContent = this.formatRupiah(info.price * qty);
                } else {
                    summaryTotalPrice.textContent = 'Menyesuaikan Spesifikasi';
                }
            }
        } else {
            if (summaryProdName) summaryProdName.textContent = 'Belum Ada Produk Dipilih';
            if (summaryProdCat) summaryProdCat.textContent = 'Pilih produk di atas atau gunakan dropdown';
            if (summaryUnitPrice) summaryUnitPrice.textContent = '-';
            if (summaryQty) summaryQty.textContent = qty + ' unit';
            if (summaryLayanan) summaryLayanan.textContent = layanan;
            if (summaryTotalPrice) summaryTotalPrice.textContent = '-';
        }
    },

    validateOrderForm: function() {
        const prod = (document.getElementById('orderProduct') || {}).value;
        const namaInput = document.getElementById('orderNama');
        const waInput = document.getElementById('orderWhatsapp');
        const layanan = (document.getElementById('orderLayanan') || {}).value || '';
        const alamatInput = document.getElementById('orderAlamat');

        const nama = namaInput ? namaInput.value.trim() : '';
        const waRaw = waInput ? waInput.value.trim() : '';
        const waDigits = waRaw.replace(/\D/g, '');
        const alamat = alamatInput ? alamatInput.value.trim() : '';

        // Reset visual border
        if (document.getElementById('orderProduct')) document.getElementById('orderProduct').style.borderColor = '#e2e8f0';
        if (namaInput) namaInput.style.borderColor = '#e2e8f0';
        if (waInput) waInput.style.borderColor = '#e2e8f0';
        if (alamatInput) alamatInput.style.borderColor = '#e2e8f0';

        if (!prod) {
            alert('Silakan pilih produk atau jasa yang ingin Anda pesan terlebih dahulu.');
            const el = document.getElementById('orderProduct');
            if (el) { el.style.borderColor = '#ef4444'; el.focus(); }
            return false;
        }
        if (!nama) {
            alert('Mohon masukkan Nama Lengkap atau Nama Instansi Anda.');
            if (namaInput) { namaInput.style.borderColor = '#ef4444'; namaInput.focus(); }
            return false;
        }
        if (!waDigits || waDigits.length < 9) {
            alert('Mohon masukkan nomor WhatsApp aktif yang valid (minimal 9 digit, contoh: 0812xxxxxxxx).');
            if (waInput) { waInput.style.borderColor = '#ef4444'; waInput.focus(); }
            return false;
        }
        if ((layanan.includes('Ekspedisi') || layanan.includes('Tempat')) && !alamat) {
            alert('Mohon lengkapi alamat pengiriman atau lokasi pengerjaan.');
            if (alamatInput) { alamatInput.style.borderColor = '#ef4444'; alamatInput.focus(); }
            return false;
        }
        return true;
    },

    generateOrderCode: function() {
        const d = new Date();
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        const rand = Math.random().toString(36).substring(2, 6).toUpperCase();
        return 'BKKA-ORD-' + y + m + day + '-' + rand;
    },

    sendOrderViaWhatsApp: function() {
        if (!this.validateOrderForm()) return;

        const prod = document.getElementById('orderProduct').value;
        const nama = document.getElementById('orderNama').value.trim();
        const wa = document.getElementById('orderWhatsapp').value.trim();
        const email = (document.getElementById('orderEmail') || {}).value || '';
        const qty = document.getElementById('orderJumlah').value;
        const layanan = document.getElementById('orderLayanan').value;
        const deadline = (document.getElementById('orderDeadline') || {}).value || '';
        const alamat = (document.getElementById('orderAlamat') || {}).value || '';
        const catatan = (document.getElementById('orderCatatan') || {}).value || '';

        const kodePesanan = this.generateOrderCode();
        const info = this.products[prod];
        const estimasiTotal = (info && info.price > 0) ? this.formatRupiah(info.price * parseInt(qty, 10)) : 'Menyesuaikan Spesifikasi';

        this.saveOrderToBackend({
            kode_pesanan: kodePesanan,
            nama: nama,
            whatsapp: wa,
            email: email,
            produk: prod,
            jumlah: qty,
            layanan: layanan,
            deadline: deadline,
            alamat: alamat,
            catatan: catatan,
            estimasi_harga: estimasiTotal
        });

        let pesan = `*FORMULIR PEMESANAN PRODUK BLUD*\n`;
        pesan += `*SMK BHINA KARYA KARANGANYAR*\n`;
        pesan += `----------------------------------------\n`;
        pesan += `*No. Tiket:* ${kodePesanan}\n`;
        pesan += `*Nama Pemesan:* ${nama}\n`;
        pesan += `*No. WhatsApp:* ${wa}\n`;
        if (email) pesan += `*Email:* ${email}\n`;
        pesan += `----------------------------------------\n`;
        pesan += `*Produk/Jasa:* ${prod}\n`;
        pesan += `*Jumlah:* ${qty} unit/pesanan\n`;
        pesan += `*Estimasi Biaya:* ${estimasiTotal}\n`;
        pesan += `*Metode Layanan:* ${layanan}\n`;
        if (deadline) pesan += `*Target Deadline:* ${deadline}\n`;
        if (alamat) pesan += `*Alamat Lokasi:* ${alamat}\n`;
        if (catatan) pesan += `*Catatan/Spesifikasi:* ${catatan}\n`;
        pesan += `----------------------------------------\n`;
        pesan += `Halo Admin BLUD BKKA, saya ingin mengonfirmasi pesanan tersebut di atas. Mohon arahan teknis dan prosedur pembayarannya. Terima kasih!`;

        // Nomor WhatsApp Admin Resmi: 081280759980 (format internasional 6281280759980)
        const waSchool = '6281280759980';
        const url = `https://api.whatsapp.com/send?phone=${waSchool}&text=${encodeURIComponent(pesan)}`;

        this.showOrderModal({
            kode_pesanan: kodePesanan,
            nama: nama,
            whatsapp: wa,
            produk: prod,
            jumlah: qty + ' unit',
            layanan: layanan,
            deadline: deadline || 'Fleksibel',
            estimasi_harga: estimasiTotal,
            wa_url: url
        });

        try {
            const win = window.open(url, '_blank');
            if (!win || win.closed || typeof win.closed === 'undefined') {
                const a = document.createElement('a');
                a.href = url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                document.body.appendChild(a);
                a.click();
                setTimeout(() => { if (a.parentNode) a.parentNode.removeChild(a); }, 200);
            }
        } catch (err) {
            window.location.href = url;
        }
    },

    handleOrderSubmit: function(e) {
        if (e && e.preventDefault) e.preventDefault();
        if (!this.validateOrderForm()) return;

        const prod = document.getElementById('orderProduct').value;
        const nama = document.getElementById('orderNama').value.trim();
        const wa = document.getElementById('orderWhatsapp').value.trim();
        const email = (document.getElementById('orderEmail') || {}).value || '';
        const qty = document.getElementById('orderJumlah').value;
        const layanan = document.getElementById('orderLayanan').value;
        const deadline = (document.getElementById('orderDeadline') || {}).value || '';
        const alamat = (document.getElementById('orderAlamat') || {}).value || '';
        const catatan = (document.getElementById('orderCatatan') || {}).value || '';

        const kodePesanan = this.generateOrderCode();
        const info = this.products[prod];
        const estimasiTotal = (info && info.price > 0) ? this.formatRupiah(info.price * parseInt(qty, 10)) : 'Menyesuaikan Spesifikasi';

        const btn = document.getElementById('btnOrderOnline');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan Pesanan...';
        }

        this.saveOrderToBackend({
            kode_pesanan: kodePesanan,
            nama: nama,
            whatsapp: wa,
            email: email,
            produk: prod,
            jumlah: qty,
            layanan: layanan,
            deadline: deadline,
            alamat: alamat,
            catatan: catatan,
            estimasi_harga: estimasiTotal
        }).finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Formulir Online & Buat Tiket';
            }

            let pesan = `Halo Admin BLUD SMK Bhina Karya, saya telah mengisi formulir pemesanan online dengan *Tiket: ${kodePesanan}* untuk produk *${prod}* (${qty} unit). Mohon konfirmasi ketersediaan dan detailnya.`;
            const waUrl = `https://api.whatsapp.com/send?phone=6281280759980&text=${encodeURIComponent(pesan)}`;

            this.showOrderModal({
                kode_pesanan: kodePesanan,
                nama: nama,
                whatsapp: wa,
                produk: prod,
                jumlah: qty + ' unit',
                layanan: layanan,
                deadline: deadline || 'Fleksibel',
                estimasi_harga: estimasiTotal,
                wa_url: waUrl
            });
        });
    },

    saveOrderToBackend: function(data) {
        return fetch('proses_pesanan.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .catch(err => {
            console.log('Catatan order lokal/fallback:', err);
            try {
                const stored = JSON.parse(localStorage.getItem('bkka_orders') || '[]');
                stored.push({ ...data, saved_at: new Date().toISOString() });
                localStorage.setItem('bkka_orders', JSON.stringify(stored));
            } catch(e){}
        });
    },

    showOrderModal: function(data) {
        this.lastOrderData = data;
        const el = (id) => document.getElementById(id);

        // 1. Perbarui Kartu Konfirmasi Inline (di area form pemesanan)
        if (el('inlineKodePesanan')) el('inlineKodePesanan').textContent = data.kode_pesanan;
        if (el('inlineTanggalPesanan')) {
            const now = new Date();
            el('inlineTanggalPesanan').textContent = now.toLocaleDateString('id-ID', {
                day: 'numeric', month: 'short', year: 'numeric'
            }) + ' • ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
        }
        if (el('inlineNama')) el('inlineNama').textContent = data.nama;
        if (el('inlineWa')) el('inlineWa').textContent = data.whatsapp;
        if (el('inlineProduk')) el('inlineProduk').textContent = data.produk;
        if (el('inlineJumlahLayanan')) el('inlineJumlahLayanan').textContent = data.jumlah + ' (' + (data.layanan || 'Ambil di Sekolah') + ')';
        if (el('inlineTotal')) el('inlineTotal').textContent = data.estimasi_harga;

        const inlineBtnWA = el('inlineBtnWA');
        if (inlineBtnWA && data.wa_url) {
            inlineBtnWA.href = data.wa_url;
            inlineBtnWA.onclick = function() {
                window.open(data.wa_url, '_blank');
                return true;
            };
        }

        const inlineBox = el('orderSuccessInline');
        if (inlineBox) {
            inlineBox.style.display = 'block';
        }

        // 2. Perbarui Modal Popup Nota
        if (el('modalKodePesanan')) el('modalKodePesanan').textContent = data.kode_pesanan;
        if (el('modalNama')) el('modalNama').textContent = data.nama;
        if (el('modalWa')) el('modalWa').textContent = data.whatsapp;
        if (el('modalProduk')) el('modalProduk').textContent = data.produk;
        if (el('modalJumlah')) el('modalJumlah').textContent = data.jumlah;
        if (el('modalLayanan')) el('modalLayanan').textContent = data.layanan;
        if (el('modalDeadline')) el('modalDeadline').textContent = data.deadline;
        if (el('modalTotal')) el('modalTotal').textContent = data.estimasi_harga;

        const btnWA = el('modalBtnWA');
        if (btnWA && data.wa_url) {
            btnWA.href = data.wa_url;
            btnWA.onclick = function() {
                window.open(data.wa_url, '_blank');
                return true;
            };
        }

        const modal = el('orderModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        // OTOMATIS MENGARAHKAN LAYAR: Scroll halus tepat ke kartu bukti pemesanan
        setTimeout(() => {
            const target = el('orderSuccessInline') || el('orderFormBox');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, 120);
    },

    closeOrderModal: function() {
        const modal = document.getElementById('orderModal');
        if (modal) modal.classList.remove('active');
        document.body.style.overflow = '';

        const inlineBox = document.getElementById('orderSuccessInline') || document.getElementById('orderFormBox');
        if (inlineBox) {
            inlineBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    },

    reopenOrderModal: function() {
        const modal = document.getElementById('orderModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    },

    copyOrderTicket: function() {
        const codeElem = document.getElementById('inlineKodePesanan') || document.getElementById('modalKodePesanan');
        if (!codeElem) return;
        const code = codeElem.textContent.trim();

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(() => {
                const btnText = document.getElementById('btnCopyText');
                if (btnText) {
                    const original = btnText.textContent;
                    btnText.textContent = 'Tersalin! ✓';
                    setTimeout(() => { btnText.textContent = original; }, 2000);
                } else {
                    alert('Nomor tiket berhasil disalin: ' + code);
                }
            }).catch(() => {
                prompt('Salin nomor tiket Anda:', code);
            });
        } else {
            prompt('Salin nomor tiket Anda:', code);
        }
    },

    resetOrderFormToNew: function() {
        const inlineBox = document.getElementById('orderSuccessInline');
        if (inlineBox) inlineBox.style.display = 'none';

        const form = document.getElementById('produkOrderForm');
        if (form) form.reset();

        this.updateSummary();

        const formBox = document.getElementById('orderFormBox');
        if (formBox) {
            formBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
};

// Global bridging for inline HTML handlers
window.pilihProduk = (n, h, l) => ProductOrderManager.pilihProduk(n, h, l);
window.stepQty = (d) => ProductOrderManager.stepQty(d);
window.handleProductChange = () => ProductOrderManager.updateSummary();
window.handleLayananChange = () => ProductOrderManager.handleLayananChange();
window.sendOrderViaWhatsApp = () => ProductOrderManager.sendOrderViaWhatsApp();
window.handleOrderSubmit = (e) => ProductOrderManager.handleOrderSubmit(e);
window.closeOrderModal = () => ProductOrderManager.closeOrderModal();
window.reopenOrderModal = () => ProductOrderManager.reopenOrderModal();
window.copyOrderTicket = () => ProductOrderManager.copyOrderTicket();
window.resetOrderFormToNew = () => ProductOrderManager.resetOrderFormToNew();
window.updateSummary = () => ProductOrderManager.updateSummary();

// ============================================
// 5. LIGHTWEIGHT HIGH-PERFORMANCE SCROLL REVEAL (Optimized for 60fps & Smooth Grid Entrance)
// ============================================
const ScrollReveal = {
    init: function() {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.querySelectorAll('.smooth-fade-up, .smooth-card-reveal').forEach(el => el.classList.add('is-visible'));
            return;
        }

        document.documentElement.classList.add('has-smooth-grid');

        const targets = document.querySelectorAll(
            '.fasilitas-grid > *, .jurusan-grid > *, .prestasi-grid > *, .produk-grid > *, ' +
            '.stat-item, .vision-card, .eskul-card, .bkk-grid > *, .kontak-grid > *, ' +
            '.article-card, .ppdb-info-card, .profil-grid > *, .smooth-fade-up, .smooth-card-reveal, ' +
            '.jurusan-detail, .kontak-info, .kontak-map, .ppdb-form, .faq-card'
        );

        if (!targets.length) return;

        if (!('IntersectionObserver' in window)) {
            targets.forEach(el => el.classList.add('is-visible'));
            return;
        }

        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.05,
            rootMargin: '40px 0px -10px 0px'
        });

        // Delay triggering above-the-fold items slightly so CSS transition plays smoothly on page enter
        setTimeout(() => {
            targets.forEach(el => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight && rect.bottom > 0) {
                    el.classList.add('is-visible');
                } else {
                    observer.observe(el);
                }
            });
        }, 50);
    }
};

// ============================================
// 6. SMOOTH PAGE TRANSITION & TOP PROGRESS BAR
// ============================================
const PageTransitionManager = {
    bar: null,

    init: function() {
        let bar = document.getElementById('page-progress-bar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'page-progress-bar';
            document.body.prepend(bar);
        }
        this.bar = bar;

        // Finish any ongoing load animation on page show
        this.finish();

        // Intercept internal navigation link clicks
        document.querySelectorAll('a[href]').forEach(link => {
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:') || link.target === '_blank') {
                return;
            }

            link.addEventListener('click', (e) => {
                if (e.ctrlKey || e.metaKey || e.shiftKey) return;

                // Start smooth top bar
                this.start();

                // Gentle page exit state
                document.body.classList.add('page-is-leaving');
            });
        });

        // Reset if coming from browser back/forward history
        window.addEventListener('pageshow', () => {
            document.body.classList.remove('page-is-leaving');
            this.finish();
        });
    },

    start: function() {
        if (!this.bar) return;
        this.bar.className = 'loading';
        this.bar.style.opacity = '1';
    },

    finish: function() {
        if (!this.bar) return;
        this.bar.className = 'finished';
        setTimeout(() => {
            if (this.bar) {
                this.bar.className = '';
                this.bar.style.width = '0%';
                this.bar.style.opacity = '0';
            }
        }, 400);
    }
};


// ============================================
// 10. FAQ ACCORDION INTERACTIVITY
// ============================================
const FAQAccordion = {
    init: function() {
        const cards = document.querySelectorAll('.faq-card');
        if (!cards.length) return;

        cards.forEach(card => {
            const q = card.querySelector('.faq-q');
            const a = card.querySelector('.faq-a');
            const chevron = card.querySelector('.fa-chevron-down');
            if (!q || !a) return;

            q.addEventListener('click', () => {
                const isOpen = a.style.display === 'block';

                // Close other cards in same container for clean accordion behavior
                const parent = card.closest('.faq-container');
                if (parent) {
                    parent.querySelectorAll('.faq-card').forEach(otherCard => {
                        if (otherCard !== card) {
                            const otherA = otherCard.querySelector('.faq-a');
                            const otherChev = otherCard.querySelector('.fa-chevron-down');
                            if (otherA) otherA.style.display = 'none';
                            otherCard.style.background = '#f8fafc';
                            otherCard.style.borderColor = '#e2e8f0';
                            if (otherChev) otherChev.style.transform = 'rotate(0deg)';
                        }
                    });
                }

                if (isOpen) {
                    a.style.display = 'none';
                    card.style.background = '#f8fafc';
                    card.style.borderColor = '#e2e8f0';
                    if (chevron) chevron.style.transform = 'rotate(0deg)';
                } else {
                    a.style.display = 'block';
                    card.style.background = '#ffffff';
                    card.style.borderColor = '#0284c7';
                    if (chevron) chevron.style.transform = 'rotate(180deg)';
                }
            });
        });
    }
};

// ============================================
// 11. FLOATING WHATSAPP BUTTON (081280759980)
// ============================================
const FloatingWhatsAppWidget = {
    init: function() {
        if (document.getElementById('waFloatingBtn')) return;

        const btn = document.createElement('a');
        btn.id = 'waFloatingBtn';
        btn.className = 'wa-floating-btn';
        btn.href = 'https://api.whatsapp.com/send?phone=6281280759980&text=Halo%20Admin%20SMK%20Bhina%20Karya,%20saya%20ingin%20konsultasi%20informasi%20sekolah%20/%20PPDB.';
        btn.target = '_blank';
        btn.rel = 'noopener noreferrer';
        btn.setAttribute('aria-label', 'Chat WhatsApp Admin SMK Bhina Karya Karanganyar');
        btn.innerHTML = `
            <div class="wa-float-icon">
                <i class="fab fa-whatsapp"></i>
                <span class="wa-pulse-ring"></span>
            </div>
            <div class="wa-float-label">
                <span class="wa-status-dot"></span>
                <span>Tanya PPDB / Admin</span>
            </div>
        `;

        document.body.appendChild(btn);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    PageTransitionManager.init();
    Chatbot.init();
    ScrollReveal.init();
    ProductOrderManager.init();
    FAQAccordion.init();
    FloatingWhatsAppWidget.init();
});


