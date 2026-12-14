@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
@php
    $adminName = session('username', 'Admin');
    $adminRole = session('user_role', 'Pengelola');
    $isAdmin   = strtolower($adminRole) === 'admin';

    $defaultTab = ($isAdmin && $errors->hasAny(['username', 'password', 'user_role'])) ? 'manajemen' : 'profil';
    $activeTab  = session('active_tab') ?? $defaultTab;

    // Paksa kembali ke 'profil' jika non-admin mencoba mengakses tab manajemen
    if (!$isAdmin && $activeTab === 'manajemen') {
        $activeTab = 'profil';
    }
@endphp

<div class="dashboard-grid" style="grid-template-columns: 1fr;">
    <div class="widget-card" style="max-width: 860px;">

        <!-- Tabs Navigation -->
        <div class="tabs">
            <button type="button" class="tab-btn {{ $activeTab === 'profil' ? 'active' : '' }}" onclick="switchTab(event, 'profil')">
                Profil Admin
            </button>

            @if($isAdmin)
            <button type="button" class="tab-btn {{ $activeTab === 'manajemen' ? 'active' : '' }}" onclick="switchTab(event, 'manajemen')">
                Manajemen Admin
            </button>
            @endif

            <button type="button" class="tab-btn {{ $activeTab === 'parameter' ? 'active' : '' }}" onclick="switchTab(event, 'parameter')">
                Parameter Sensor
            </button>

            <button type="button" class="tab-btn {{ $activeTab === 'notifikasi' ? 'active' : '' }}" onclick="switchTab(event, 'notifikasi')">
                Sistem Notifikasi
            </button>
        </div>

        @if(session('success'))
        <div style="padding: 12px 16px; background: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 16px; font-size: 14px; font-weight: 600;">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div style="padding: 12px 16px; background: #fee2e2; color: #991b1b; border-radius: 8px; margin-bottom: 16px; font-size: 14px; font-weight: 600;">
            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
        </div>
        @endif

        @if($errors->any())
        <div style="padding: 12px 16px; background: #fee2e2; color: #991b1b; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
            <strong>Data belum valid:</strong>

            <ul style="margin: 8px 0 0 18px;">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Tab: Profil -->
        <div id="tab-profil" class="tab-pane {{ $activeTab === 'profil' ? 'active' : '' }}">
            <h3 class="section-title">Informasi Akun Anda</h3>

            <form onsubmit="event.preventDefault(); showToast('Data akun tersinkronisasi dengan tabel USER_ACCESS Supabase.', 'info');">
                <div class="form-group">
                    <label>Username</label>
                    <input
                        type="text"
                        class="form-control"
                        value="{{ $adminName }}"
                        readonly>
                </div>

                <div class="form-group">
                    <label>Role Akses</label>
                    <input
                        type="text"
                        class="form-control"
                        value="{{ $adminRole }}"
                        readonly>
                </div>

                <div class="form-group">
                    <label>Status Autentikasi</label>
                    <input
                        type="text"
                        class="form-control"
                        value="Terverifikasi (PostgreSQL Supabase)"
                        readonly>
                </div>

                <button type="submit" class="btn-primary" style="width: auto; padding: 10px 24px;">
                    <i class="fas fa-info-circle"></i> Info Profil
                </button>
            </form>
        </div>

        <!-- Tab: Manajemen Admin Baru (Khusus Role Admin) -->
        @if($isAdmin)
        <div id="tab-manajemen" class="tab-pane {{ $activeTab === 'manajemen' ? 'active' : '' }}">
            <h3 class="section-title">Tambah Admin Baru</h3>

            <p style="color: var(--text-secondary); margin-bottom: 24px; font-size: 14px;">
                Daftarkan akun baru ke tabel <strong>USER_ACCESS</strong> Supabase untuk memberikan akses masuk ke sistem pemantauan DL-VN.
            </p>

            <form action="{{ route('settings.add_admin') }}" method="POST" style="margin-bottom: 32px;">
                @csrf

                <div class="form-group">
                    <label>Username Baru</label>
                    <input
                        type="text"
                        name="username"
                        class="form-control"
                        placeholder="Masukkan username (contoh: operator_depok)"
                        required
                        maxlength="100"
                        value="{{ old('username') }}">
                </div>

                <div class="form-group">
                    <label>Role Akses</label>
                    <select name="user_role" class="form-control" required>
                        <option value="">-- Pilih Role --</option>
                        <option value="Admin" {{ old('user_role') === 'Admin' ? 'selected' : '' }}>Admin</option>
                        <option value="Operator" {{ old('user_role') === 'Operator' ? 'selected' : '' }}>Operator</option>
                        <option value="Teknisi" {{ old('user_role') === 'Teknisi' ? 'selected' : '' }}>Teknisi</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        placeholder="Minimal 6 karakter"
                        required
                        minlength="6"
                        maxlength="100"
                        autocomplete="new-password">
                </div>

                <button type="submit" class="btn-primary" style="width: auto; padding: 10px 24px;">
                    <i class="fas fa-user-plus"></i> Daftarkan Admin
                </button>
            </form>

            <!-- Daftar Admin Terdaftar -->
            <hr style="border: none; border-top: 1px solid #e2e8f0; margin-bottom: 20px;">
            <h4 class="section-title" style="font-size: 16px; margin-bottom: 12px;">Daftar Akun Terdaftar</h4>

            <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px;">
                <table style="width: 100%; border-collapse: collapse; font-size: 14px; text-align: left;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 10px 14px; color: #475569;">Username</th>
                            <th style="padding: 10px 14px; color: #475569;">Role</th>
                            <th style="padding: 10px 14px; color: #475569;">User ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admins ?? [] as $admin)
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 10px 14px; font-weight: 600;">{{ $admin->USERNAME }}</td>
                            <td style="padding: 10px 14px;">
                                <span style="background: #eff6ff; color: var(--primary-blue); padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700;">
                                    {{ $admin->USER_ROLE }}
                                </span>
                            </td>
                            <td style="padding: 10px 14px; font-family: monospace; font-size: 12px; color: #64748b;">
                                {{ $admin->USER_ID }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" style="padding: 16px; text-align: center; color: #64748b;">
                                Belum ada data akun di tabel USER_ACCESS.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Tab: Parameter Sensor -->
        <div id="tab-parameter" class="tab-pane {{ $activeTab === 'parameter' ? 'active' : '' }}">
            <h3 class="section-title">Ambang Batas Peringatan (Thresholds)</h3>

            <p style="color: var(--text-secondary); margin-bottom: 24px; font-size: 14px;">
                Atur batas nilai sensor untuk memicu peringatan otomatis.
                Pada tahap ini perubahan parameter masih berupa simulasi tampilan dan belum disimpan ke database.
            </p>

            <form onsubmit="event.preventDefault(); showToast('Parameter sensor berhasil diperbarui pada tampilan lokal.', 'success');">
                <div class="dashboard-grid" style="gap: 16px; margin-bottom: 24px;">
                    <div class="form-group" style="margin: 0;">
                        <label>Batas Waspada Ketinggian (Cm)</label>
                        <input
                            type="number"
                            class="form-control"
                            value="100"
                            min="0"
                            max="500"
                            required>
                    </div>

                    <div class="form-group" style="margin: 0;">
                        <label>Batas Kritis Ketinggian (Cm)</label>
                        <input
                            type="number"
                            class="form-control"
                            value="150"
                            min="0"
                            max="500"
                            required>
                    </div>

                    <div class="form-group" style="margin: 0;">
                        <label>Batas Arus Air (L/min)</label>
                        <input
                            type="number"
                            class="form-control"
                            value="20"
                            min="0"
                            max="1000"
                            required>
                    </div>

                    <div class="form-group" style="margin: 0;">
                        <label>Curah Hujan Tinggi (mm/jam)</label>
                        <input
                            type="number"
                            class="form-control"
                            value="50"
                            min="0"
                            max="500"
                            required>
                    </div>
                </div>

                <button type="submit" class="btn-primary" style="width: auto; padding: 10px 24px;">
                    Simpan Parameter
                </button>
            </form>
        </div>

        <!-- Tab: Notifikasi -->
        <div id="tab-notifikasi" class="tab-pane {{ $activeTab === 'notifikasi' ? 'active' : '' }}">
            <h3 class="section-title">Pengaturan Integrasi Peringatan</h3>

            <p style="color: var(--text-secondary); margin-bottom: 24px; font-size: 14px;">
                Pengaturan ini digunakan sebagai simulasi tampilan. Kontrol sirine yang menulis ke Supabase berada pada halaman Perangkat.
            </p>

            <div style="display: flex; flex-direction: column; gap: 24px; margin-bottom: 32px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h4 style="margin-bottom: 4px;">Sirine Peringatan Dini (EWS)</h4>
                        <p style="font-size: 12px; color: var(--text-secondary);">
                            Aktifkan sirine di Node Hilir secara otomatis jika status Waspada.
                        </p>
                    </div>

                    <label class="toggle-switch">
                        <input
                            type="checkbox"
                            checked
                            onchange="showToast('Status Sirine Otomatis diperbarui pada tampilan lokal.', 'info')">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    function switchTab(event, tabId) {
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        document.querySelectorAll('.tab-pane').forEach(pane => {
            pane.classList.remove('active');
        });

        if (event && event.currentTarget) {
            event.currentTarget.classList.add('active');
        }

        const targetTab = document.getElementById('tab-' + tabId);

        if (targetTab) {
            targetTab.classList.add('active');
        }
    }
</script>
@endsection