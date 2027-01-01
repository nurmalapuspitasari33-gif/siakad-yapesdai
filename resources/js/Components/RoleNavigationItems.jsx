export default function roleNavigationItems(role, activeItem, options = {}) {
    const adminItems = [
        { id: 'dashboard', label: 'Ringkasan', sectionTitle: 'Utama', href: route('admin.dashboard') },
        { id: 'tahun-ajaran', label: 'Tahun Ajaran', sectionTitle: 'Data Master', href: route('admin.tahun-ajaran.index') },
        { id: 'kelas', label: 'Kelas', href: route('admin.kelas.index') },
        { id: 'guru', label: 'Data Guru', sectionTitle: 'Data Guru', href: route('admin.guru.index') },
        { id: 'penugasan-rapor', label: 'Penugasan BK & Ekstrakurikuler', href: route('admin.penugasan-rapor.index') },
        { id: 'guru-piket', label: 'Guru Piket', sectionTitle: 'Guru Piket & Kehadiran', href: route('guru-piket.index') },
        { id: 'rekap-kehadiran', label: 'Rekap Kehadiran', href: route('rekap-kehadiran.index') },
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
        { id: 'sertifikat-pkl', label: 'Cetak Sertifikat PKL', href: route('admin.sertifikat-pkl.index') },
        { id: 'pengaturan-akun', label: 'Pengaturan Akun', href: route('profile.edit') },
    ];
    const guruItems = [
        { id: 'dashboard', label: 'Ringkasan', sectionTitle: 'Utama', href: route('guru.dashboard') },
        { id: 'jadwal', label: 'Jadwal Mengajar', sectionTitle: 'Akademik & Ujian', href: route('guru.jadwal.index') },
        { id: 'nilai', label: 'Input Nilai', href: route('guru.nilai.index') },
        { id: 'ujian', label: 'Ujian & Bank Soal', href: route('guru.ujian.index') },
        { id: 'hasil-ujian', label: 'Hasil Ujian', href: route('guru.hasil-ujian.index') },
        { id: 'administrasi-kelas', label: 'Administrasi Kelas', sectionTitle: 'Laporan & Pengaturan', href: route('guru.administrasi-kelas.index') },
        { id: 'presensi-harian-kelas', label: 'Presensi Harian Kelas', sectionTitle: 'Laporan & Pengaturan', href: route('guru.presensi-harian-kelas.index') },
        { id: 'guru-piket', label: 'Guru Piket', sectionTitle: 'Guru Piket & Kehadiran', href: route('guru-piket.index') },
        { id: 'rekap-kehadiran', label: 'Rekap Kehadiran', sectionTitle: 'Guru Piket & Kehadiran', href: route('rekap-kehadiran.index') },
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
        { id: 'rekap-kehadiran', label: 'Rekap Kehadiran', sectionTitle: 'Guru Piket & Kehadiran', href: route('rekap-kehadiran.index') },
        { id: 'pengaturan-akun', label: 'Pengaturan Akun', href: route('profile.edit') },
    ];
    const curriculumNavigationItems = options.can_manage_kurikulum && role !== 'admin'
        ? [
            { id: 'tugas-mengajar', label: 'Pembagian Tugas Guru (Pengampu)', sectionTitle: 'Kurikulum & Jadwal', href: route('admin.tugas-mengajar.index'), active: route().current('admin.tugas-mengajar.*') },
            { id: 'jadwal', label: 'Penyusunan & Generate Jadwal', sectionTitle: 'Kurikulum & Jadwal', href: route('admin.jadwal.index'), active: route().current('admin.jadwal.*') },
            { id: 'timetable-masters', label: 'Master Penjadwalan', sectionTitle: 'Kurikulum & Jadwal', href: route('admin.timetable.master.index'), active: route().current('admin.timetable.master.*') },
            { id: 'timetable-constraints', label: 'Matriks & Aturan Jadwal', sectionTitle: 'Kurikulum & Jadwal', href: route('admin.timetable.constraints.index'), active: route().current('admin.timetable.constraints.*') },
            { id: 'susunan-mapel-rapor', label: 'Mapel, Rapor & Kokurikuler', sectionTitle: 'Kurikulum & Jadwal', href: route('admin.mapel.index', { tab: 'urutan-rapor' }), active: route().current('admin.mapel.*') },
        ]
        : [];
    const teacherNavigationItems = guruItems
        .filter((item) => item.id !== 'presensi-harian-kelas' || options.isWaliKelas)
        .filter((item) => item.id !== 'rapor-wali' || options.isWaliKelas)
        .filter((item) => item.id !== 'rapor-pesantren' || options.isWaliKelas)
        .filter((item) => item.id !== 'rapor-pkl' || options.hasPklClass)
        .filter((item) => item.id !== 'guru-piket'
            || options.canAccessGuruPiket
            || options.hasGuruPiketSchedule)
        .filter((item) => item.id !== 'rekap-kehadiran' || options.canViewRekap || role === 'waka_kesiswaan')
        .filter((item) => item.id !== 'jadwal' || curriculumNavigationItems.length === 0)
        .map((item) => item.id === 'rapor-wali'
            ? { ...item, badge: options.waliKelasName }
            : item);
    if (options.can_manage_kurikulum && role !== 'admin') {
        const administrationItem = teacherNavigationItems.find((item) => item.id === 'administrasi-kelas');
        if (administrationItem) {
            administrationItem.href = route('admin.administrasi-kelas.index');
            administrationItem.active = false;
        }
        teacherNavigationItems.splice(1, 0, ...curriculumNavigationItems);
    }
    const wakaNavigationItems = [
        ...teacherNavigationItems,
        ...wakaKesiswaanItems,
    ];
    const capabilityNavigationItems = [];

    if (options.has_nilai_pesantren) {
        capabilityNavigationItems.push({
            id: 'nilai-pesantren',
            label: 'Input Nilai Pesantren',
            sectionTitle: 'Kepesantrenan',
            href: route('guru.nilai-pesantren.index'),
            active: route().current('guru.nilai-pesantren.index'),
        });
    }

    if (options.is_kaprog_kepesantrenan) {
        capabilityNavigationItems.push({
            id: 'rekap-sholat',
            label: 'Rekap Sholat Pesantren',
            sectionTitle: 'Kepesantrenan',
            href: route('kepesantrenan.rekap-sholat.index'),
            active: route().current('kepesantrenan.rekap-sholat.index'),
        });
    }

    if (options.is_kaprog_pkl) {
        capabilityNavigationItems.push(
            {
                id: 'nilai-pkl',
                label: 'Nilai PKL',
                sectionTitle: 'Praktik Kerja Lapangan',
                href: route('guru.nilai-pkl.index'),
                active: route().current('guru.nilai-pkl.index'),
            },
            {
                id: 'sertifikat-pkl',
                label: 'Sertifikat PKL',
                href: route('guru.sertifikat-pkl.index'),
                active: route().current('guru.sertifikat-pkl.index')
                    || route().current('guru.sertifikat-pkl.cetak'),
            },
        );
    }

    if (options.guru_bk) {
        capabilityNavigationItems.push({
            id: 'rekap-absensi',
            label: 'Rekap Absensi Rapor',
            sectionTitle: 'Bimbingan Konseling',
            href: route('bk.rekap-absensi.index'),
            active: route().current('bk.rekap-absensi.index'),
        });
    }

    if (options.pembina_ekstra) {
        capabilityNavigationItems.push({
            id: 'input-nilai-ekstra',
            label: 'Input Nilai Ekstra',
            sectionTitle: 'Ekstrakurikuler',
            href: route('ekstrakurikuler.input-nilai.index'),
            active: route().current('ekstrakurikuler.input-nilai.index'),
        });
    }
    const roleItems = {
        admin: adminItems,
        guru: teacherNavigationItems,
        siswa: siswaItems,
        waka_kesiswaan: wakaNavigationItems,
        waka_kurikulum: [
            ...curriculumNavigationItems,
            { id: 'pengaturan-akun', label: 'Pengaturan Akun', href: route('profile.edit') },
        ],
        kepala_sekolah: kepalaSekolahItems,
    };
    const baseItems = [...(roleItems[role] ?? [])];

    if (role !== 'admin' && (options.canAccessGuruPiket || options.hasGuruPiketSchedule)
        && !baseItems.some((item) => item.id === 'guru-piket')) {
        const rekapIndex = baseItems.findIndex((item) => item.id === 'rekap-kehadiran');
        const guruPiketItem = {
            id: 'guru-piket',
            label: 'Guru Piket',
            sectionTitle: 'Guru Piket & Kehadiran',
            href: route('guru-piket.index'),
            active: route().current('guru-piket.index'),
        };
        baseItems.splice(rekapIndex === -1 ? baseItems.length : rekapIndex, 0, guruPiketItem);
    }

    if (options.canViewRekap && !baseItems.some((item) => item.id === 'rekap-kehadiran')) {
        const anchorIndex = baseItems.findIndex((item) => ['rapor-wali', 'pengaturan-akun'].includes(item.id));
        baseItems.splice(anchorIndex === -1 ? baseItems.length : anchorIndex, 0, {
            id: 'rekap-kehadiran',
            label: 'Rekap Kehadiran',
            sectionTitle: 'Guru Piket & Kehadiran',
            href: route('rekap-kehadiran.index'),
            active: route().current('rekap-kehadiran.index'),
        });
    }

    const extraItems = ['guru', 'waka_kesiswaan'].includes(role)
        ? capabilityNavigationItems.filter(
            (item) => !baseItems.some((baseItem) => baseItem.id === item.id),
        )
        : [];
    const accountIndex = baseItems.findIndex((item) => item.id === 'pengaturan-akun');
    baseItems.splice(accountIndex === -1 ? baseItems.length : accountIndex, 0, ...extraItems);

    return [...new Map(baseItems.map((item) => [item.id, item])).values()].map((item) => ({
        ...item,
        isRoute: true,
        active: item.id === activeItem
            || item.active === true
            || (item.id === 'pengaturan-akun' && route().current('profile.edit')),
    }));
}
