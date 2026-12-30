import { execFileSync } from 'node:child_process';
import type { Fixture } from './fixtures';

const target = process.env.ACCEPTANCE_TEST_TARGET ?? '';
const multisite = target.endsWith('-multisite');

/** Path of the site under test: a subsite if WordPress runs as a network. */
export const sitePath = multisite ? '/site1' : '';

function exec(service: string, command: string[], input = ''): string {
  return execFileSync('docker', ['compose', 'exec', '-T', service, ...command], { encoding: 'utf8', input });
}

function wp(args: string[], input?: string): string {
  return exec('wpcli', ['wp', `--url=${process.env.ACCEPTANCE_TEST_URL}${sitePath}`, ...args], input);
}

const network = multisite ? ['--network'] : [];

function isInstalled(): boolean {
  return wp(['plugin', 'list', '--field=name']).split('\n').includes('attachmentav');
}

export function removeAttachmentAV(): void {
  if (isInstalled()) {
    wp(['plugin', 'deactivate', 'attachmentav', ...network]);
    wp(['plugin', 'delete', 'attachmentav']);
  }
}

/** Installs the plugin from the zip built by run.sh. blockUnscannable: false is the default of the plugin. */
export function installAttachmentAV({ blockUnscannable }: { blockUnscannable: boolean }): void {
  const apiKey = process.env.ACCEPTANCE_TEST_ATTACHMENTAV_API_KEY;
  if (!apiKey) {
    throw new Error('ACCEPTANCE_TEST_ATTACHMENTAV_API_KEY is not set');
  }
  if (!isInstalled()) {
    wp(['plugin', 'install', '/acceptance-test/tmp/attachmentav.zip', multisite ? '--activate-network' : '--activate']);
  }
  // Passed via stdin: arguments show up in error messages.
  wp(['option', 'update', 'attachmentav_api_key'], apiKey);
  wp(['option', 'update', 'attachmentav_block_unscannable', String(blockUnscannable)]);
}

/** How many copies of the file WordPress has accepted so far. */
export function countReceived(file: Fixture): number {
  const script = `
    cd /var/www/html/wp-content
    # Gravity Forms keeps files of rejected submissions in tmp for a while.
    [ ! -d uploads ] || find uploads -type f -size "$1c" -not -path '*/gravity_forms/*/tmp/*' -exec sha256sum {} +
    [ ! -f acceptance-test-received.txt ] || cat acceptance-test-received.txt
  `;
  const output = exec('wordpress', ['bash', '-c', script, 'bash', String(file.buffer.length)]);
  return output.split('\n').filter((line) => line.startsWith(file.sha256)).length;
}
