/**
 * Minimal ISO/IEC 18004 QR encoder (byte mode, ECC level M, versions 1–40).
 * Ported from the MOLOFY static site generator — produces scannable codes.
 */

export type QrCode = {
    size: number;
    modules: boolean[][];
};

const ECC_CODEWORDS_PER_BLOCK = [
    0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26,
    26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28,
    28, 28, 28,
];
const ERROR_CORRECTION_BLOCKS = [
    0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17,
    18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49,
];
const MAX_VERSION = 40;
const FORMAT_BITS_LEVEL_M = 0;
const BYTE_MODE = 4;
const PAD_BYTES = [0xec, 0x11];
const QUIET_ZONE = 4;
const PENALTY_RUN = 3;
const PENALTY_BLOCK = 3;
const PENALTY_FINDER = 40;
const PENALTY_BALANCE = 10;

const MASKS: Array<(x: number, y: number) => boolean> = [
    (x, y) => (x + y) % 2 === 0,
    (_x, y) => y % 2 === 0,
    (x) => x % 3 === 0,
    (x, y) => (x + y) % 3 === 0,
    (x, y) => (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0,
    (x, y) => ((x * y) % 2) + ((x * y) % 3) === 0,
    (x, y) => (((x * y) % 2) + ((x * y) % 3)) % 2 === 0,
    (x, y) => (((x + y) % 2) + ((x * y) % 3)) % 2 === 0,
];

const bit = (value: number, i: number): boolean => ((value >>> i) & 1) !== 0;

function gfMultiply(x: number, y: number): number {
    let z = 0;

    for (let i = 7; i >= 0; i -= 1) {
        z = (z << 1) ^ ((z >>> 7) * 0x11d);
        z ^= ((y >>> i) & 1) * x;
    }

    return z;
}

function reedSolomonDivisor(degree: number): number[] {
    const result = Array.from({ length: degree }, () => 0);
    result[degree - 1] = 1;
    let root = 1;

    for (let i = 0; i < degree; i += 1) {
        for (let j = 0; j < degree; j += 1) {
            result[j] = gfMultiply(result[j], root);
            if (j + 1 < degree) {
                result[j] ^= result[j + 1];
            }
        }
        root = gfMultiply(root, 2);
    }

    return result;
}

function reedSolomonRemainder(data: number[], divisor: number[]): number[] {
    const result = divisor.map(() => 0);

    data.forEach((byte) => {
        const factor = byte ^ (result.shift() as number);
        result.push(0);
        divisor.forEach((coef, i) => {
            result[i] ^= gfMultiply(coef, factor);
        });
    });

    return result;
}

function rawDataModules(version: number): number {
    let result = (16 * version + 128) * version + 64;

    if (version >= 2) {
        const alignCount = Math.floor(version / 7) + 2;
        result -= (25 * alignCount - 10) * alignCount - 55;
        if (version >= 7) {
            result -= 36;
        }
    }

    return result;
}

function alignmentPositions(version: number, size: number): number[] {
    if (version === 1) {
        return [];
    }

    const count = Math.floor(version / 7) + 2;
    const step =
        version === 32
            ? 26
            : Math.ceil((version * 4 + 4) / (count * 2 - 2)) * 2;
    const result = [6];

    for (let pos = size - 7; result.length < count; pos -= step) {
        result.splice(1, 0, pos);
    }

    return result;
}

function addErrorCorrection(data: number[], version: number): number[] {
    const blockCount = ERROR_CORRECTION_BLOCKS[version];
    const eccLength = ECC_CODEWORDS_PER_BLOCK[version];
    const rawCodewords = Math.floor(rawDataModules(version) / 8);
    const shortBlocks = blockCount - (rawCodewords % blockCount);
    const shortBlockLength = Math.floor(rawCodewords / blockCount);
    const divisor = reedSolomonDivisor(eccLength);
    const blocks: number[][] = [];

    for (let i = 0, k = 0; i < blockCount; i += 1) {
        const block = data.slice(
            k,
            k + shortBlockLength - eccLength + (i < shortBlocks ? 0 : 1),
        );
        k += block.length;
        const ecc = reedSolomonRemainder(block, divisor);
        if (i < shortBlocks) {
            block.push(0);
        }
        blocks.push(block.concat(ecc));
    }

    const result: number[] = [];

    for (let i = 0; i < blocks[0].length; i += 1) {
        blocks.forEach((block, j) => {
            if (i !== shortBlockLength - eccLength || j >= shortBlocks) {
                result.push(block[i]);
            }
        });
    }

    return result;
}

function encodeData(bytes: number[]): { version: number; codewords: number[] } {
    for (let version = 1; version <= MAX_VERSION; version += 1) {
        const capacityBits =
            (Math.floor(rawDataModules(version) / 8) -
                ECC_CODEWORDS_PER_BLOCK[version] *
                    ERROR_CORRECTION_BLOCKS[version]) *
            8;
        const countBits = version < 10 ? 8 : 16;

        if (4 + countBits + bytes.length * 8 > capacityBits) {
            continue;
        }

        const bits: number[] = [];
        const push = (value: number, length: number): void => {
            for (let i = length - 1; i >= 0; i -= 1) {
                bits.push((value >>> i) & 1);
            }
        };

        push(BYTE_MODE, 4);
        push(bytes.length, countBits);
        bytes.forEach((b) => push(b, 8));
        push(0, Math.min(4, capacityBits - bits.length));
        push(0, (8 - (bits.length % 8)) % 8);

        for (let i = 0; bits.length < capacityBits; i += 1) {
            push(PAD_BYTES[i % 2], 8);
        }

        const codewords: number[] = [];

        for (let i = 0; i < bits.length; i += 8) {
            codewords.push(parseInt(bits.slice(i, i + 8).join(''), 2));
        }

        return { version, codewords: addErrorCorrection(codewords, version) };
    }

    throw new RangeError('Text is too long for a QR code.');
}

function penalty(modules: boolean[][]): number {
    const size = modules.length;
    const lines = modules.map((row) => row.map(Number).join(''));

    for (let x = 0; x < size; x += 1) {
        lines.push(modules.map((row) => (row[x] ? 1 : 0)).join(''));
    }

    let score = 0;

    lines.forEach((line) => {
        (line.match(/0{5,}|1{5,}/g) || []).forEach((run) => {
            score += PENALTY_RUN + run.length - 5;
        });

        const padded = `0000${line}0000`;

        for (
            let i = padded.indexOf('1011101');
            i !== -1;
            i = padded.indexOf('1011101', i + 1)
        ) {
            if (
                padded.slice(i - 4, i) === '0000' ||
                padded.slice(i + 7, i + 11) === '0000'
            ) {
                score += PENALTY_FINDER;
            }
        }
    });

    let dark = 0;

    for (let y = 0; y < size; y += 1) {
        for (let x = 0; x < size; x += 1) {
            if (modules[y][x]) {
                dark += 1;
            }

            if (x < size - 1 && y < size - 1) {
                const c = modules[y][x];
                if (
                    c === modules[y][x + 1] &&
                    c === modules[y + 1][x] &&
                    c === modules[y + 1][x + 1]
                ) {
                    score += PENALTY_BLOCK;
                }
            }
        }
    }

    const total = size * size;
    score +=
        (Math.ceil(Math.abs(dark * 20 - total * 10) / total) - 1) *
        PENALTY_BALANCE;

    return score;
}

/**
 * Encode UTF-8 text as a QR code matrix.
 */
export function encodeQr(text: string): QrCode {
    const { version, codewords } = encodeData(
        Array.from(new TextEncoder().encode(text)),
    );
    const size = version * 4 + 17;
    const modules = Array.from({ length: size }, () =>
        Array.from({ length: size }, () => false),
    );
    const reserved = Array.from({ length: size }, () =>
        Array.from({ length: size }, () => false),
    );

    const set = (x: number, y: number, dark: boolean): void => {
        modules[y][x] = dark;
        reserved[y][x] = true;
    };

    for (let i = 0; i < size; i += 1) {
        set(6, i, i % 2 === 0);
        set(i, 6, i % 2 === 0);
    }

    (
        [
            [3, 3],
            [size - 4, 3],
            [3, size - 4],
        ] as Array<[number, number]>
    ).forEach(([cx, cy]) => {
        for (let dy = -4; dy <= 4; dy += 1) {
            for (let dx = -4; dx <= 4; dx += 1) {
                const x = cx + dx;
                const y = cy + dy;
                const dist = Math.max(Math.abs(dx), Math.abs(dy));
                if (x >= 0 && x < size && y >= 0 && y < size) {
                    set(x, y, dist !== 2 && dist !== 4);
                }
            }
        }
    });

    const align = alignmentPositions(version, size);
    const last = align.length - 1;

    align.forEach((ay, i) => {
        align.forEach((ax, j) => {
            if (
                (i === 0 && j === 0) ||
                (i === 0 && j === last) ||
                (i === last && j === 0)
            ) {
                return;
            }

            for (let dy = -2; dy <= 2; dy += 1) {
                for (let dx = -2; dx <= 2; dx += 1) {
                    set(
                        ax + dx,
                        ay + dy,
                        Math.max(Math.abs(dx), Math.abs(dy)) !== 1,
                    );
                }
            }
        });
    });

    const drawFormat = (mask: number): void => {
        const data = (FORMAT_BITS_LEVEL_M << 3) | mask;
        let rem = data;

        for (let i = 0; i < 10; i += 1) {
            rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
        }

        const bits = ((data << 10) | rem) ^ 0x5412;

        for (let i = 0; i <= 5; i += 1) {
            set(8, i, bit(bits, i));
        }
        set(8, 7, bit(bits, 6));
        set(8, 8, bit(bits, 7));
        set(7, 8, bit(bits, 8));
        for (let i = 9; i < 15; i += 1) {
            set(14 - i, 8, bit(bits, i));
        }
        for (let i = 0; i < 8; i += 1) {
            set(size - 1 - i, 8, bit(bits, i));
        }
        for (let i = 8; i < 15; i += 1) {
            set(8, size - 15 + i, bit(bits, i));
        }
        set(8, size - 8, true);
    };

    drawFormat(0);

    if (version >= 7) {
        let rem = version;

        for (let i = 0; i < 12; i += 1) {
            rem = (rem << 1) ^ ((rem >>> 11) * 0x1f25);
        }

        const bits = (version << 12) | rem;

        for (let i = 0; i < 18; i += 1) {
            const a = size - 11 + (i % 3);
            const b = Math.floor(i / 3);
            set(a, b, bit(bits, i));
            set(b, a, bit(bits, i));
        }
    }

    let i = 0;

    for (let right = size - 1; right >= 1; right -= 2) {
        if (right === 6) {
            right = 5;
        }

        for (let vert = 0; vert < size; vert += 1) {
            for (let j = 0; j < 2; j += 1) {
                const x = right - j;
                const upward = ((right + 1) & 2) === 0;
                const y = upward ? size - 1 - vert : vert;

                if (!reserved[y][x] && i < codewords.length * 8) {
                    modules[y][x] = bit(codewords[i >>> 3], 7 - (i & 7));
                    i += 1;
                }
            }
        }
    }

    const applyMask = (mask: number): void => {
        for (let y = 0; y < size; y += 1) {
            for (let x = 0; x < size; x += 1) {
                if (!reserved[y][x] && MASKS[mask](x, y)) {
                    modules[y][x] = !modules[y][x];
                }
            }
        }
    };

    let bestMask = 0;
    let bestScore = Infinity;

    MASKS.forEach((_, mask) => {
        applyMask(mask);
        drawFormat(mask);
        const score = penalty(modules);
        if (score < bestScore) {
            bestScore = score;
            bestMask = mask;
        }
        applyMask(mask);
    });

    applyMask(bestMask);
    drawFormat(bestMask);

    return { size, modules };
}

/**
 * Render a QR code as an inline SVG string.
 */
export function qrToSvg(code: QrCode, label: string): string {
    const full = code.size + QUIET_ZONE * 2;
    let path = '';

    code.modules.forEach((row, y) => {
        row.forEach((dark, x) => {
            if (dark) {
                path += `M${x + QUIET_ZONE} ${y + QUIET_ZONE}h1v1h-1z`;
            }
        });
    });

    const safeLabel = label
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;');

    return `<svg class="qr-code" viewBox="0 0 ${full} ${full}" role="img" aria-label="${safeLabel}" shape-rendering="crispEdges" xmlns="http://www.w3.org/2000/svg"><rect width="${full}" height="${full}" fill="#fff"/><path d="${path}" fill="#0c2340"/></svg>`;
}

/**
 * Render a QR code as a PNG data URL for download.
 */
export function qrToPng(code: QrCode, pixelsPerModule = 12): string {
    const full = code.size + QUIET_ZONE * 2;
    const canvas = document.createElement('canvas');
    canvas.width = full * pixelsPerModule;
    canvas.height = full * pixelsPerModule;
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        return '';
    }

    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#0c2340';

    code.modules.forEach((row, y) => {
        row.forEach((dark, x) => {
            if (dark) {
                ctx.fillRect(
                    (x + QUIET_ZONE) * pixelsPerModule,
                    (y + QUIET_ZONE) * pixelsPerModule,
                    pixelsPerModule,
                    pixelsPerModule,
                );
            }
        });
    });

    return canvas.toDataURL('image/png');
}
