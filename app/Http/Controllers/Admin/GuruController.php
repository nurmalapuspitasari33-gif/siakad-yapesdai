<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\PenugasanKaprogKonsentrasi;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\SpreadsheetFile;
use App\Support\TemporaryPasswordGenerator;
use App\Support\UsernameGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuruController extends Controller
{
    private const KAPROG_CONCENTRATION_CODES = ['FI', 'AK', 'TKR', 'TSM'];

    private const KAPROG_CONCENTRATION_NAMES = [
        'Farmasi Industri',
        'Akuntansi',
        'Akuntansi dan Keuangan Lembaga',
        'Teknik Kendaraan Ringan',
        'Teknik Sepeda Motor',
    ];

    private const IMPORT_HEADERS = [
        'niky',
        'nama_lengkap',
        'email',
        'no_wa',
        'is_wali_kelas',
        'nama_kelas_wali',
        'kode_guru',
    ];

    private const IMPORT_HEADER_ALIASES = [
        'nip' => 'niky',
    ];

    public function index(): Response
    {
        $kaprogConcentrations = KonsentrasiKeahlian::query()
            ->where(fn ($query) => $query
                ->whereIn('kode_konsentrasi', self::KAPROG_CONCENTRATION_CODES)
                ->orWhereIn('nama_konsentrasi', self::KAPROG_CONCENTRATION_NAMES))
            ->with([
                'programKeahlian:id,nama_jurusan',
                'penugasanKaprog.user:id,name',
            ])
            ->orderBy('id')
            ->get(['id', 'program_keahlian_id', 'kode_konsentrasi', 'nama_konsentrasi']);

        return Inertia::render('Admin/Guru/Index', [
            'gurus' => Guru::query()
                ->with('user:id,name,username,email,no_wa,role,is_kaprog_kepesantrenan')
                ->orderBy('nama_lengkap')
                ->paginate(10)
                ->withQueryString(),
            'kurikulumAssignments' => [
                'waka_guru_id' => Guru::query()->where('jabatan_kurikulum', 'waka_kurikulum')->value('id'),
                'asisten_guru_id' => Guru::query()->where('jabatan_kurikulum', 'asisten_waka_kurikulum')->value('id'),
            ],
            'wakaKesiswaanUserId' => User::query()
                ->where('role', 'waka_kesiswaan')
                ->whereHas('guru')
                ->value('id'),
            'wakaKesiswaanGuruOptions' => Guru::query()
                ->whereHas('user', fn ($query) => $query->whereIn('role', [
                    'guru',
                    'waka_kesiswaan',
                    'kepala_sekolah',
                ]))
                ->orderBy('nama_lengkap')
                ->get(['user_id', 'nama_lengkap'])
                ->map(fn (Guru $guru): array => [
                    'id' => $guru->user_id,
                    'nama_lengkap' => $guru->nama_lengkap,
                ]),
            'kepalaSekolahUserId' => User::query()
                ->where('role', 'kepala_sekolah')
                ->whereHas('guru')
                ->value('id'),
            'kepalaSekolahGuruOptions' => Guru::query()
                ->whereHas('user', fn ($query) => $query->whereIn('role', [
                    'guru',
                    'waka_kesiswaan',
                    'kepala_sekolah',
                ]))
                ->orderBy('nama_lengkap')
                ->get(['user_id', 'nama_lengkap'])
                ->map(fn (Guru $guru): array => [
                    'id' => $guru->user_id,
                    'nama_lengkap' => $guru->nama_lengkap,
                ]),
            'kurikulumGuruOptions' => Guru::query()
                ->whereHas('user', fn ($query) => $query->where('role', 'guru'))
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap']),
            'kaprogConcentrations' => $kaprogConcentrations->map(fn (KonsentrasiKeahlian $concentration): array => [
                'id' => $concentration->id,
                'kode' => $concentration->kode_konsentrasi,
                'nama' => $concentration->nama_konsentrasi,
                'program' => $concentration->programKeahlian?->nama_jurusan,
                'user_id' => (string) ($concentration->penugasanKaprog?->user_id ?? ''),
                'kaprog' => $concentration->penugasanKaprog?->user?->name,
            ]),
            'kaprogGuruOptions' => Guru::query()
                ->whereHas('user', fn ($query) => $query->where('role', 'guru'))
                ->with('user:id,name')
                ->orderBy('nama_lengkap')
                ->get(['id', 'user_id', 'nama_lengkap'])
                ->map(fn (Guru $guru): array => [
                    'id' => $guru->user_id,
                    'nama' => $guru->nama_lengkap,
                ]),
        ]);
    }

    public function updateKurikulumRoles(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'waka_guru_id' => ['nullable', 'integer', Rule::exists('gurus', 'id')],
            'asisten_guru_id' => ['nullable', 'integer', 'different:waka_guru_id', Rule::exists('gurus', 'id')],
        ], [
            'asisten_guru_id.different' => 'Waka Kurikulum dan Asisten Waka harus ditugaskan kepada guru yang berbeda.',
        ]);
        $guruIds = array_values(array_filter([
            $validated['waka_guru_id'] ?? null,
            $validated['asisten_guru_id'] ?? null,
        ]));
        $eligibleGuruCount = Guru::query()
            ->whereIn('id', $guruIds)
            ->whereHas('user', fn ($query) => $query->where('role', 'guru'))
            ->count();

        if ($eligibleGuruCount !== count($guruIds)) {
            throw ValidationException::withMessages([
                'waka_guru_id' => 'Pilih akun yang terdaftar sebagai guru.',
            ]);
        }

        DB::transaction(function () use ($validated): void {
            Guru::query()
                ->whereIn('jabatan_kurikulum', ['waka_kurikulum', 'asisten_waka_kurikulum'])
                ->update(['jabatan_kurikulum' => null]);

            if ($validated['waka_guru_id'] ?? null) {
                Guru::query()
                    ->whereKey($validated['waka_guru_id'])
                    ->update(['jabatan_kurikulum' => 'waka_kurikulum']);
            }

            if ($validated['asisten_guru_id'] ?? null) {
                Guru::query()
                    ->whereKey($validated['asisten_guru_id'])
                    ->update(['jabatan_kurikulum' => 'asisten_waka_kurikulum']);
            }
        });

        return to_route('admin.guru.index')->with('success', 'Jabatan Waka Kurikulum berhasil diperbarui.');
    }

    public function updateWakaKesiswaan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        if (
            ($validated['user_id'] ?? null) !== null
            && ! User::query()
                ->whereKey($validated['user_id'])
                ->whereIn('role', ['guru', 'waka_kesiswaan', 'kepala_sekolah'])
                ->whereHas('guru')
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'user_id' => 'Pilih akun guru yang memiliki data guru.',
            ]);
        }

        DB::transaction(function () use ($validated): void {
            User::query()
                ->where('role', 'waka_kesiswaan')
                ->whereHas('guru')
                ->update(['role' => 'guru']);

            if ($validated['user_id'] ?? null) {
                User::query()
                    ->whereKey($validated['user_id'])
                    ->update(['role' => 'waka_kesiswaan']);
            }
        });

        return to_route('admin.guru.index')->with('success', 'Penugasan Waka Kesiswaan berhasil diperbarui.');
    }

    public function updateKepalaSekolah(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        if (
            ($validated['user_id'] ?? null) !== null
            && ! User::query()
                ->whereKey($validated['user_id'])
                ->whereIn('role', ['guru', 'waka_kesiswaan', 'kepala_sekolah'])
                ->whereHas('guru')
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'user_id' => 'Pilih akun guru yang memiliki data guru.',
            ]);
        }

        DB::transaction(function () use ($validated): void {
            User::query()
                ->where('role', 'kepala_sekolah')
                ->whereHas('guru')
                ->update(['role' => 'guru']);

            if ($validated['user_id'] ?? null) {
                User::query()
                    ->whereKey($validated['user_id'])
                    ->update(['role' => 'kepala_sekolah']);
            }
        });

        return to_route('admin.guru.index')->with('success', 'Penugasan Kepala Sekolah berhasil diperbarui.');
    }

    public function updateKaprogKonsentrasi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kaprog_assignments' => ['required', 'array'],
            'kaprog_assignments.*.konsentrasi_keahlian_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('konsentrasi_keahlians', 'id')
                    ->where(fn ($query) => $query
                        ->whereIn('kode_konsentrasi', self::KAPROG_CONCENTRATION_CODES)
                        ->orWhereIn('nama_konsentrasi', self::KAPROG_CONCENTRATION_NAMES)),
            ],
            'kaprog_assignments.*.user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'guru'),
                Rule::exists('gurus', 'user_id'),
            ],
        ]);
        $expectedConcentrationIds = KonsentrasiKeahlian::query()
            ->where(fn ($query) => $query
                ->whereIn('kode_konsentrasi', self::KAPROG_CONCENTRATION_CODES)
                ->orWhereIn('nama_konsentrasi', self::KAPROG_CONCENTRATION_NAMES))
            ->orderBy('id')
            ->pluck('id')
            ->map(fn (int $id): int => $id)
            ->all();
        $submittedConcentrationIds = collect($validated['kaprog_assignments'])
            ->pluck('konsentrasi_keahlian_id')
            ->map(fn (int $id): int => $id)
            ->sort()
            ->values()
            ->all();

        if ($expectedConcentrationIds !== $submittedConcentrationIds) {
            throw ValidationException::withMessages([
                'kaprog_assignments' => 'Pilih penugasan untuk setiap konsentrasi keahlian yang tersedia.',
            ]);
        }

        DB::transaction(function () use ($validated): void {
            foreach ($validated['kaprog_assignments'] as $assignment) {
                $concentrationId = (int) $assignment['konsentrasi_keahlian_id'];
                $userId = $assignment['user_id'] ?? null;

                if ($userId === null) {
                    PenugasanKaprogKonsentrasi::query()
                        ->where('konsentrasi_keahlian_id', $concentrationId)
                        ->delete();

                    continue;
                }

                PenugasanKaprogKonsentrasi::query()->updateOrCreate(
                    ['konsentrasi_keahlian_id' => $concentrationId],
                    ['user_id' => (int) $userId],
                );
            }
        });

        return to_route('admin.guru.index')->with('success', 'Penugasan Kaprog konsentrasi berhasil diperbarui.');
    }

    public function credentialsPdf(TemporaryPasswordGenerator $passwords): HttpResponse
    {
        $credentials = DB::transaction(function () use ($passwords): array {
            $teachers = Guru::query()
                ->with([
                    'user' => fn ($query) => $query
                        ->select(['id', 'username'])
                        ->lockForUpdate(),
                ])
                ->whereHas('user', fn ($query) => $query->where('role', 'guru'))
                ->orderBy('nama_lengkap')
                ->get(['id', 'user_id', 'nip', 'nama_lengkap']);
            $issuedPasswords = [];
            $credentials = [];

            foreach ($teachers as $teacher) {
                do {
                    $temporaryPassword = $passwords->generate();
                } while (isset($issuedPasswords[$temporaryPassword]));

                $issuedPasswords[$temporaryPassword] = true;
                $teacher->user->forceFill([
                    'password' => Hash::make($temporaryPassword),
                    'must_change_password' => true,
                ])->save();

                $credentials[] = [
                    'nip' => $teacher->nip,
                    'name' => $teacher->nama_lengkap,
                    'username' => $teacher->user->username,
                    'password' => $temporaryPassword,
                ];
            }

            return $credentials;
        });

        return response()
            ->view('admin.guru.credentials-pdf', ['credentials' => $credentials])
            ->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function template(): StreamedResponse
    {
        return SpreadsheetFile::downloadTemplate('template-guru.xlsx', self::IMPORT_HEADERS);
    }

    public function import(
        Request $request,
        UsernameGenerator $usernames,
        TemporaryPasswordGenerator $passwords,
    ): RedirectResponse {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:5120'],
        ]);
        $rows = SpreadsheetFile::readRows(
            $validated['file'],
            self::IMPORT_HEADERS,
            self::IMPORT_HEADER_ALIASES,
            ['kode_guru'],
        );
        $nikyCandidates = collect($rows)
            ->map(fn (array $item): string => mb_strtolower(trim((string) ($item['data']['niky'] ?? ''))))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $emailCandidates = collect($rows)
            ->map(fn (array $item): string => mb_strtolower(trim((string) ($item['data']['email'] ?? ''))))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $existingNiky = $this->existingNormalizedValues('gurus', 'nip', $nikyCandidates);
        $existingEmails = $this->existingTeacherEmails($emailCandidates);
        $activeYearId = TahunAjaran::query()->where('is_aktif', true)->value('id');
        $classes = $activeYearId
            ? Kelas::query()->where('tahun_ajaran_id', $activeYearId)->get(['id', 'nama_kelas', 'wali_kelas_id'])
            : collect();
        $classesByName = $classes->groupBy(fn (Kelas $kelas): string => mb_strtolower($kelas->nama_kelas));
        $errors = [];
        $skippedRows = [];
        $seenNiky = [];
        $seenEmails = [];
        $seenClassIds = [];
        $teachers = [];

        foreach ($rows as $item) {
            $rowNumber = $item['row'];
            $data = $item['data'];
            $data['email'] = trim((string) ($data['email'] ?? '')) ?: null;
            $nikyKey = mb_strtolower(trim((string) ($data['niky'] ?? '')));
            $emailKey = mb_strtolower(trim((string) ($data['email'] ?? '')));

            if (isset($existingNiky[$nikyKey]) || ($emailKey !== '' && isset($existingEmails[$emailKey]))) {
                $skippedRows[] = $rowNumber;

                continue;
            }

            $isHomeroomTeacher = trim((string) ($data['is_wali_kelas'] ?? ''));
            $data['is_wali_kelas'] = $isHomeroomTeacher === '' ? 'tidak' : mb_strtolower($isHomeroomTeacher);
            $validator = Validator::make($data, [
                'niky' => ['required', 'string', 'max:255', Rule::unique('gurus', 'nip')],
                'nama_lengkap' => ['required', 'string', 'max:255'],
                'kode_guru' => ['nullable', 'string', 'max:10'],
                'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
                'no_wa' => ['nullable', 'string', 'max:30'],
                'is_wali_kelas' => ['required', Rule::in(['ya', 'tidak'])],
                'nama_kelas_wali' => ['nullable', 'string', 'max:255', 'required_if:is_wali_kelas,ya'],
            ], [], ['niky' => 'NIKY']);

            if ($validator->fails()) {
                $errors[] = "Baris {$rowNumber}: ".implode(' ', $validator->errors()->all());

                continue;
            }

            $data = $validator->validated();
            $nikyKey = mb_strtolower($data['niky']);
            $emailKey = mb_strtolower((string) ($data['email'] ?? ''));

            if (isset($seenNiky[$nikyKey])) {
                $errors[] = "Baris {$rowNumber}: NIKY duplikat di dalam file.";
            }

            if ($emailKey !== '' && isset($seenEmails[$emailKey])) {
                $errors[] = "Baris {$rowNumber}: Email duplikat di dalam file.";
            }

            $seenNiky[$nikyKey] = true;

            if ($emailKey !== '') {
                $seenEmails[$emailKey] = true;
            }

            $classId = null;

            if ($data['is_wali_kelas'] === 'ya') {
                $classKey = mb_strtolower($data['nama_kelas_wali']);
                $matchingClasses = $classesByName->get($classKey, collect());

                if (! $activeYearId || $matchingClasses->count() !== 1) {
                    $errors[] = "Baris {$rowNumber}: Kelas wali tidak ditemukan secara unik pada tahun ajaran aktif.";
                } else {
                    $class = $matchingClasses->first();
                    $classId = $class->id;

                    if ($class->wali_kelas_id !== null) {
                        $errors[] = "Baris {$rowNumber}: Kelas {$class->nama_kelas} sudah memiliki wali kelas.";
                    }

                    if (isset($seenClassIds[$classId])) {
                        $errors[] = "Baris {$rowNumber}: Kelas wali yang sama dicantumkan lebih dari sekali.";
                    }

                    $seenClassIds[$classId] = true;
                }
            }

            $teachers[] = [
                'data' => $data,
                'class_id' => $classId,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => implode("\n", $errors)]);
        }

        $credentials = DB::transaction(function () use ($teachers, $usernames, $passwords): array {
            $credentials = [];

            foreach ($teachers as $teacher) {
                $data = $teacher['data'];
                $username = $usernames->generate($data['nama_lengkap']);
                $temporaryPassword = $passwords->generate();
                $user = User::create([
                    'name' => $data['nama_lengkap'],
                    'username' => $username,
                    'email' => $data['email'] ?? null,
                    'no_wa' => $data['no_wa'] ?? null,
                    'password' => Hash::make($temporaryPassword),
                    'role' => 'guru',
                ]);
                $user->forceFill([
                    'email_verified_at' => now(),
                    'must_change_password' => true,
                ])->save();

                $guru = Guru::create([
                    'user_id' => $user->id,
                    'nip' => $data['niky'],
                    'kode_guru' => $data['kode_guru'] ?? null,
                    'nama_lengkap' => $data['nama_lengkap'],
                    'is_wali_kelas' => $data['is_wali_kelas'] === 'ya',
                ]);

                if ($teacher['class_id'] !== null) {
                    Kelas::query()->whereKey($teacher['class_id'])->update(['wali_kelas_id' => $guru->id]);
                }

                $credentials[] = [
                    'name' => $data['nama_lengkap'],
                    'username' => $username,
                    'password' => $temporaryPassword,
                ];
            }

            return $credentials;
        });

        $message = count($teachers).' guru baru berhasil diimpor.';

        if ($skippedRows !== []) {
            $message .= ' '.count($skippedRows).' baris dilewati karena NIKY atau email sudah terdaftar.';
        }

        if ($credentials !== []) {
            $message .= ' Catat password sementara yang ditampilkan satu kali; password wajib diganti saat login pertama.';
        }

        return to_route('admin.guru.index')
            ->with('success', $message)
            ->with('temporary_credentials', $credentials);
    }

    public function store(Request $request, TemporaryPasswordGenerator $passwords): RedirectResponse
    {
        $this->normalizeUsernameInput($request);

        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:255', Rule::unique('gurus', 'nip')],
            'kode_guru' => ['nullable', 'string', 'max:10'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/\A[a-z0-9._-]+\z/',
                'not_regex:/\A\d{16}\z/',
                Rule::unique('users', 'username'),
            ],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'is_wali_kelas' => ['required', 'boolean'],
            'is_kaprog_kepesantrenan' => ['sometimes', 'boolean'],
        ], [
            'nip.required' => 'NIKY wajib diisi.',
            'nip.unique' => 'NIKY sudah digunakan.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'username.not_regex' => 'Username tidak boleh berupa 16 digit angka karena akan dianggap sebagai NIK.',
            'email.unique' => 'Email sudah digunakan.',
        ], ['nip' => 'NIKY']);

        $isKaprogKepesantrenan = (bool) ($validated['is_kaprog_kepesantrenan'] ?? false);
        $temporaryPassword = $passwords->generate();
        $username = DB::transaction(function () use ($validated, $isKaprogKepesantrenan, $temporaryPassword): string {
            if ($isKaprogKepesantrenan) {
                User::query()->where('is_kaprog_kepesantrenan', true)->update([
                    'is_kaprog_kepesantrenan' => false,
                ]);
            }

            $user = User::create([
                'name' => $validated['nama_lengkap'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'no_wa' => $validated['no_wa'] ?? null,
                'password' => Hash::make($temporaryPassword),
                'role' => 'guru',
                'is_kaprog_kepesantrenan' => $isKaprogKepesantrenan,
            ]);
            $user->forceFill([
                'email_verified_at' => now(),
                'must_change_password' => true,
            ])->save();

            Guru::create([
                'user_id' => $user->id,
                'nip' => $validated['nip'],
                'kode_guru' => $validated['kode_guru'] ?? null,
                'nama_lengkap' => $validated['nama_lengkap'],
                'is_wali_kelas' => $validated['is_wali_kelas'],
            ]);

            return $user->username;
        });

        return to_route('admin.guru.index')
            ->with('success', "Data guru berhasil ditambahkan. Username: {$username}. Guru wajib mengganti password saat login pertama.")
            ->with('temporary_credentials', [[
                'name' => $validated['nama_lengkap'],
                'username' => $username,
                'password' => $temporaryPassword,
            ]]);
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $guru->load('user');
        $this->normalizeUsernameInput($request);

        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:255', Rule::unique('gurus', 'nip')->ignore($guru)],
            'kode_guru' => ['nullable', 'string', 'max:10'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/\A[a-z0-9._-]+\z/',
                'not_regex:/\A\d{16}\z/',
                Rule::unique('users', 'username')->ignore($guru->user),
            ],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($guru->user)],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8'],
            'is_wali_kelas' => ['required', 'boolean'],
            'is_kaprog_kepesantrenan' => ['sometimes', 'boolean'],
        ], [
            'nip.required' => 'NIKY wajib diisi.',
            'nip.unique' => 'NIKY sudah digunakan.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'username.not_regex' => 'Username tidak boleh berupa 16 digit angka karena akan dianggap sebagai NIK.',
            'email.unique' => 'Email sudah digunakan.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ], ['nip' => 'NIKY']);

        $isKaprogKepesantrenan = (bool) ($validated['is_kaprog_kepesantrenan'] ?? $guru->user->is_kaprog_kepesantrenan);
        DB::transaction(function () use ($guru, $validated, $isKaprogKepesantrenan): void {
            if ($isKaprogKepesantrenan) {
                User::query()
                    ->where('is_kaprog_kepesantrenan', true)
                    ->where('id', '!=', $guru->user_id)
                    ->update(['is_kaprog_kepesantrenan' => false]);
            }

            $userData = [
                'name' => $validated['nama_lengkap'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'no_wa' => $validated['no_wa'] ?? null,
                'is_kaprog_kepesantrenan' => $isKaprogKepesantrenan,
            ];

            if ($guru->user->email !== ($validated['email'] ?? null)) {
                $userData['email_verified_at'] = null;
            }

            if (! empty($validated['password'])) {
                $userData['password'] = $validated['password'];
                $userData['must_change_password'] = true;
            }

            $guru->user->forceFill($userData)->save();
            $guru->update([
                'nip' => $validated['nip'],
                'kode_guru' => $validated['kode_guru'] ?? null,
                'nama_lengkap' => $validated['nama_lengkap'],
                'is_wali_kelas' => $validated['is_wali_kelas'],
            ]);
        });

        return to_route('admin.guru.index')->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        if (
            $guru->jadwals()->exists()
            || $guru->tugasMengajars()->exists()
            || $guru->ujians()->exists()
            || $guru->kelasWalian()->exists()
        ) {
            return back()->with('error', 'Guru tidak dapat dihapus karena masih memiliki jadwal, penugasan mengajar, ujian, atau kelas wali.');
        }

        $guru->user()->delete();

        return to_route('admin.guru.index')->with('success', 'Data guru berhasil dihapus.');
    }

    public function resetPassword(Guru $guru, TemporaryPasswordGenerator $passwords): RedirectResponse
    {
        $temporaryPassword = $passwords->generate();
        $guru->user->forceFill([
            'password' => Hash::make($temporaryPassword),
            'must_change_password' => true,
        ])->save();

        return to_route('admin.guru.index')
            ->with('success', 'Password sementara berhasil dibuat dan wajib diganti saat login berikutnya.')
            ->with('temporary_password_teacher', $temporaryPassword)
            ->with('temporary_password_teacher_guru', $guru->id);
    }

    private function normalizeUsernameInput(Request $request): void
    {
        $username = $request->input('username');

        if (is_string($username)) {
            $request->merge(['username' => Str::lower(trim($username))]);
        }
    }

    /**
     * @param  array<int, string>  $values
     * @return array<string, true>
     */
    private function existingNormalizedValues(string $table, string $column, array $values): array
    {
        $existingValues = [];

        foreach (array_chunk($values, 500) as $valueChunk) {
            $matches = DB::table($table)
                ->whereIn(DB::raw("LOWER({$column})"), $valueChunk)
                ->pluck($column);

            foreach ($matches as $value) {
                $existingValues[mb_strtolower(trim((string) $value))] = true;
            }
        }

        return $existingValues;
    }

    /**
     * @param  array<int, string>  $emails
     * @return array<string, true>
     */
    private function existingTeacherEmails(array $emails): array
    {
        $existingEmails = [];

        foreach (array_chunk($emails, 500) as $emailChunk) {
            $matches = DB::table('users')
                ->join('gurus', 'gurus.user_id', '=', 'users.id')
                ->whereIn(DB::raw('LOWER(users.email)'), $emailChunk)
                ->pluck('users.email');

            foreach ($matches as $email) {
                $existingEmails[mb_strtolower(trim((string) $email))] = true;
            }
        }

        return $existingEmails;
    }
}
