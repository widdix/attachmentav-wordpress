import { randomUUID, createHash } from 'node:crypto';
import { zipSync, strToU8 } from 'fflate';

// Must match the limit in plugin/includes/class-attachmentav-loader.php.
export const MAX_SCAN_SIZE = 25_000_000;

export interface Fixture {
  name: string;
  mimeType: string;
  buffer: Buffer;
  sha256: string;
}

// The harmless EICAR test file, which every virus scanner reports as malware.
// Assembled from parts so that scanners do not flag this source file.
const EICAR = ['X5O!P%@AP[4\\PZX54(P^)7CC)7}$', 'EICAR-STANDARD-ANTIVIRUS', '-TEST-FILE!$H+H*'].join('');

function fixture(extension: string, mimeType: string, content: Uint8Array): Fixture {
  const buffer = Buffer.from(content);
  return {
    // Neutral on purpose: error messages contain the name, and the tests look for
    // words like "infected" in them.
    name: `upload-${randomUUID().slice(0, 8)}.${extension}`,
    mimeType,
    buffer,
    sha256: createHash('sha256').update(buffer).digest('hex'),
  };
}

// EICAR is only detected if (almost) nothing follows it, so it cannot be padded to
// a certain size. Large files are uncompressed zips with a filler next to it.
function zipOfSize(size: number, file: Record<string, Uint8Array>): Uint8Array {
  const build = (fillerSize: number) =>
    zipSync({ ...file, 'filler.txt': new Uint8Array(fillerSize).fill(0x61) }, { level: 0 });
  const zip = build(size - build(0).length);
  if (zip.length !== size) {
    throw new Error(`Expected a zip of ${size} bytes, got ${zip.length}`);
  }
  return zip;
}

export const cleanText = () =>
  fixture('txt', 'text/plain', strToU8(`Hello from the attachmentAV tests ${randomUUID()}\n`));

export const infectedText = () => fixture('txt', 'text/plain', strToU8(EICAR));

export const cleanZip = (size: number) =>
  fixture('zip', 'application/zip', zipOfSize(size, { 'readme.txt': strToU8(randomUUID()) }));

export const infectedZip = (size: number) =>
  fixture('zip', 'application/zip', zipOfSize(size, { 'eicar.com': strToU8(EICAR) }));
