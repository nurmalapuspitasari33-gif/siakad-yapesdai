export default function roleNavigationItems(role, activeItem, options = {}) {
    const adminItems = [
        { id: 'dashboard', label: 'Ringkasan', sectionTitle: 'Utama', href: route('admin.dashboard') },
        { id: 'tahun-ajaran', label: 'Tahun Ajaran', sectionTitle: 'Data Master', href: route('admin.tahun-ajaran.index') },
        { id: 'kelas', label: 'Kelas', href: route('admin.kelas.index') },
        { id: 'guru', label: 'Data Guru', sectionTitle: 'Data Guru', href: route('admin.guru.index') },
        { id: 'penugasan-rapor', label: 'Penugasan BK & Ekstrakurikuler', href: route('admin.penugasan-rapor.index') },
        { id: 'guru-piket', label: 'Guru Piket', sectionTitle: 'Guru Piket & Kehadiran', href: route('guru-piket.index') },
        { id: 'rekap-kehadiran', label: 'Rekap Kehadiran', href: route('rekap-kehadiran.index') },
        { id: 'kepesantrenan', label: 'Rapor Kepesantrenan', href: route('admin.kepesantrenan.index') },
        { id: 'tugas-mengajar', label: 'Pembagian Tugas Guru (Pengampu)', sectionTitle: 'Kurikulum & Jadwal', href: route('admin.tugas-mengajar.index') },
        { id: 'jadwal', label: 'Penyusunan & Generate Jadwal', sectionTitle: 'Kurikulum & Jadwal', href: route('admin.jadwal.index') },
        { id: 'timetable-masters', label: 'Master Penjadwalan', href: route('admin.timetable.master.index') },
        { id: 'timetable-constraints', label: 'Matriks & Aturan Jadwal', href: route('admin.timetable.constraints.index') },
        { id: 'susunan-mapel-rapor', label: 'Mapel, Rapor & Kokurikuler', sectionTitle: 'Kurikulum & Jadwal', href: route('admin.mapel.index', { tab: 'urutan-rapor' }) },
        { id: 'siswa', label: 'Data Siswa', sectionTitle: 'Data Siswa', href: route('admin.siswa.index') },
        { id: 'ujian', label: 'Monitoring Ujian', href: route('admin.ujian.index') },
        { id: 'hasil-ujian', label: 'Hasil Ujian', href: route('admin.hasil-ujian.index') },
        { id: 'spmb', label: 'Pendaftaran SPMB', sectionTitle: 'SPMB & PPDB', href: route('admin.spmb.index') },
        { id: 'spmb-cms', label: 'Gelombang & Konten SPMB', href: route('admin.spmb-cms.index') },
        { id: 'beasiswa', label: 'Kategori Beasiswa', href: route('admin.beasiswa.index') },
        { id: 'tagihan', label: 'Tagihan', href: route('admin.tagihan.index') },
        { id: 'laporan', label: 'Laporan', sectionTitle: 'Laporan & Pengaturan', href: route('admin.laporan.index') },
        { id: 'administrasi-kelas', label: 'Administrasi Kelas', href: route('admin.administrasi-kelas.index') },
        { id: 'rekap-ekstrakurikuler', label: 'Rekap Ekstrakurikuler', href: route('admin.ekstrakurikuler.rekap') },
        { id: 'pengaturan', label: 'Pengaturan Sekolah', href: route('admin.pengaturan.index') },
        { id: 'rapor-wali', label: 'Cetak Rapor Kelas', sectionTitle: 'Cetak Rapor & Sertifikat', href: route('admin.rapor-wali.index') },
        { id: 'rapor-pkl', label: 'Cetak Rapor PKL', href: route('admin.rapor-pkl.index') },
        { id: 'rapor-pesantren', label: 'Cetak Rapor Kepesantrenan', href: route('admin.rapor-pesantren.index') },
        { id: 'sertifikat-pkl', label: 'Cetak Sertifikat PKL', href: route('admin.sertifikat-pkl.index') },
        { id: 'pengaturan-akun', label: 'Pengaturan Akun', href: route('profile.edit') },
    ];
    const guruItems = [
        { id: 'dashboard', label: 'Ringkasan', sectionTitle: 'Utama', href: route('guru.dashboard') },
        { id: 'jadwal', label: 'Jadwal Mengajar', sectionTitle: 'Akademik & Ujian', href: route('guru.jadwal.index') },
        { id: 'nilai', label: 'Input Nilai', href: route('guru.nilai.index') },
        { id: 'ujian', label: 'Ujian & Bank Soal', href: route('guru.ujian.index') },
        { id: 'hasil-ujian', label: 'Hasil Ujian', href: route('guru.hasil-ujian.index') },
        { id: 'presensi-harian-kelas', label: 'Presensi Harian Kelas', sectionTitle: 'Laporan & Pengaturan', href: route('guru.presensi-harian-kelas.index') },
        { id: 'guru-piket', label: 'Guru Piket', sectionTitle: 'Guru Piket & Kehadiran', href: route('guru-piket.index') },
        { id: 'rekap-kehadiran', label: 'Rekap Kehadiran', href: route('rekap-kehadiran.index') },
        { id: 'administrasi-kelas', label: 'Administrasi Kelas', href: route('guru.administrasi-kelas.index') },
        { id: 'rapor-wali', label: 'Rapor Kelas Wali', sectionTitle: 'Wali Kelas', href: route('guru.rapor-wali.index') },
        ...(options.hasPklClass
            ? [{ id: 'rapor-pkl', label: 'Rapor PKL', href: route('walikelas.rapor-pkl.index') }]
            : []),
        { id: 'rapor-pesantren', label: 'Rapor Kepesantrenan', href: route('walikelas.rapor-pesantren.index') },
        { id: 'pengaturan-akun', label: 'Pengaturan Akun', href: route('profile.edit') },
    ];
    const siswaItems = options.isCandidate
        ? [
              { id: 'dashboard', label: 'Ringkasan', sectionTitle: 'Utama', href: route('siswa.dashboard') },
              { id: 'spmb', label: 'Formulir SPMB', sectionTitle: 'SPMB & PPDB', href: route('siswa.spmb.index') },
              { id: 'pengaturan-akun', label: 'Pengaturan Akun', sectionTitle: 'Laporan & Pengaturan', href: route('profile.edit') },
          ]
        : [
              { id: 'dashboard', label: 'Ringkasan', sectionTitle: 'Utama', href: route('siswa.dashboard') },
              { id: 'jadwal', label: 'Jadwal Pelajaran', sectionTitle: 'Akademik & Ujian', href: route('siswa.jadwal.index') },
              { id: 'presensi', label: 'Riwayat Kehadiran', href: route('siswa.presensi.index') },
              { id: 'ujian', label: 'Ujian Online', href: route('siswa.ujian.index') },
              { id: 'rapor', label: 'Rapor', sectionTitle: 'Laporan & Pengaturan', href: route('siswa.rapor.index') },
              { id: 'tagihan', label: 'Tagihan Sekolah', href: route('siswa.tagihan.index') },
              { id: 'pengaturan-akun', label: 'Pengaturan Akun', href: route('profile.edit') },
          ];
    const wakaKesiswaanItems = [
        { id: 'rekap-kehadiran-bulanan', label: 'Rekap Bulanan', sectionTitle: 'Kesiswaan', href: route('rekap-kehadiran.bulanan') },
    ];
    const kepalaSekolahItems = [
        { id: 'rekap-kehadiran', label: 'Rekap Kehadiran', sectionTitle: 'Laporan & Pengaturan', href: route('rekap-kehadiran.index') },
        { id: 'pengaturan-akun', label: 'Pengaturan Akun', href: route('profile.edit') },
    ];
    const teacherNavigationItems = guruItems
        .filter((item) => item.id !== 'presensi-harian-kelas' || options.isWaliKelas)
        .filter((item) => item.id !== 'rapor-wali' || options.isWaliKelas)
        .filter((item) => item.id !== 'rapor-pesantren' || options.isWaliKelas)
        .filter((item) => item.id !== 'rapor-pkl' || options.hasPklClass)
        .filter((item) => item.id !== 'guru-piket' || options.hasGuruPiketSchedule)
        .filter((item) => item.id !== 'rekap-kehadiran' || options.canViewRekap || role === 'waka_kesiswaan')
        .map((item) => item.id === 'rapor-wali'
            ? { ...item, badge: options.waliKelasName }
            : item);
    const wakaNavigationItems = [
        ...teacherNavigationItems,
        ...wakaKesiswaanItems,
    ];
    const roleItems = {
        admin: adminItems,
        guru: teacherNavigationItems,
        siswa: siswaItems,
        waka_kesiswaan: wakaNavigationItems,
        kepala_sekolah: kepalaSekolahItems,
    };

    return (roleItems[role] ?? []).map((item) => ({
        ...item,
        isRoute: true,
        active: item.id === activeItem
            || (item.id === 'pengaturan-akun' && route().current('profile.edit')),
    }));
}
