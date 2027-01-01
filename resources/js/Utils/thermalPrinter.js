const serviceUuids = [
    '000018f0-0000-1000-8000-00805f9b34fb',
    '0000ff00-0000-1000-8000-00805f9b34fb',
    '0000ffe0-0000-1000-8000-00805f9b34fb',
    '49535343-fe7d-4ae5-8fa9-9fafd205e455',
];

const characteristicUuids = [
    '00002af1-0000-1000-8000-00805f9b34fb',
    '0000ff02-0000-1000-8000-00805f9b34fb',
    '0000ff01-0000-1000-8000-00805f9b34fb',
    '0000ffe1-0000-1000-8000-00805f9b34fb',
    '49535343-8841-43f4-a8d4-ecbe34729bb3',
];

function printableText(value) {
    return String(value ?? '—')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^\x20-\x7E]/g, '?');
}

function wrapLine(value, width) {
    const words = printableText(value).split(/\s+/);
    const lines = [];
    let line = '';

    words.forEach((word) => {
        if (word.length > width) {
            if (line) {
                lines.push(line);
                line = '';
            }

            for (let index = 0; index < word.length; index += width) {
                lines.push(word.slice(index, index + width));
            }
            return;
        }

        if (line && `${line} ${word}`.length > width) {
            lines.push(line);
            line = word;
        } else {
            line = line ? `${line} ${word}` : word;
        }
    });

    if (line) {
        lines.push(line);
    }

    return lines;
}

async function findWriteCharacteristic(server) {
    for (const serviceUuid of serviceUuids) {
        try {
            const service = await server.getPrimaryService(serviceUuid);
            const characteristics = await service.getCharacteristics();
            const characteristic = characteristics.find((item) => (
                characteristicUuids.includes(item.uuid)
                && (item.properties.write || item.properties.writeWithoutResponse)
            ));

            if (characteristic) {
                return characteristic;
            }
        } catch {
            continue;
        }
    }

    throw new Error('Printer tidak menyediakan layanan Bluetooth LE ESC/POS yang didukung.');
}

async function writeChunks(characteristic, bytes) {
    const maxLength = Math.min(characteristic.maxWriteValueLength || 180, 180);
    const write = characteristic.properties.write
        ? characteristic.writeValueWithResponse?.bind(characteristic)
            ?? characteristic.writeValue?.bind(characteristic)
        : characteristic.writeValueWithoutResponse?.bind(characteristic)
            ?? characteristic.writeValue?.bind(characteristic);

    if (!write) {
        throw new Error('Printer tidak mendukung penulisan data Bluetooth.');
    }

    for (let offset = 0; offset < bytes.length; offset += maxLength) {
        await write(bytes.slice(offset, Math.min(offset + maxLength, bytes.length)));
    }
}

export async function printThermalReceipt(surat, paperWidth = 58) {
    if (!('bluetooth' in navigator)) {
        throw new Error('Bluetooth Web tidak tersedia. Gunakan Chrome pada koneksi aman (HTTPS).');
    }

    const device = await navigator.bluetooth.requestDevice({
        acceptAllDevices: true,
        optionalServices: serviceUuids,
    });

    if (!device.gatt) {
        throw new Error('Perangkat yang dipilih tidak mendukung koneksi Bluetooth LE.');
    }

    const server = await device.gatt.connect();

    try {
        const characteristic = await findWriteCharacteristic(server);
        const width = paperWidth === 80 ? 48 : 32;
        const separator = '-'.repeat(width);
        const lines = [
            ...wrapLine('SURAT IZIN SISWA', width),
            ...wrapLine(surat.jenis === 'masuk' ? 'IZIN MASUK' : 'IZIN KELUAR', width),
            separator,
            ...wrapLine(`Nomor: ${surat.nomor_surat || '—'}`, width),
            ...wrapLine(`Tanggal: ${surat.tanggal}`, width),
            ...wrapLine(`Jam: ${surat.jam}`, width),
            ...wrapLine(`Siswa: ${surat.siswa || '—'}`, width),
            ...wrapLine(`Kelas: ${surat.kelas || '—'}`, width),
            ...wrapLine(`Guru piket: ${surat.guru_piket || '—'}`, width),
            ...wrapLine(`Guru BK: ${surat.guru_bk || '—'}`, width),
            ...(surat.menit_terlambat
                ? wrapLine(`Terlambat: ${surat.menit_terlambat} menit`, width)
                : []),
            ...wrapLine(`Alasan: ${surat.alasan || '—'}`, width),
            ...wrapLine(`Status kembali: ${surat.status_kembali || '—'}`, width),
            separator,
            '',
            '',
        ];
        const encoder = new TextEncoder();
        const header = new Uint8Array([0x1b, 0x40, 0x1b, 0x61, 0x01]);
        const body = encoder.encode(`${lines.join('\n')}\n`);
        const footer = new Uint8Array([0x1b, 0x61, 0x00, 0x1d, 0x56, 0x00]);
        const bytes = new Uint8Array(header.length + body.length + footer.length);

        bytes.set(header);
        bytes.set(body, header.length);
        bytes.set(footer, header.length + body.length);

        await writeChunks(characteristic, bytes);
    } finally {
        if (device.gatt.connected) {
            device.gatt.disconnect();
        }
    }
}
