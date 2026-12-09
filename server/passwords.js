import crypto from 'node:crypto';

const PREFIX = 'scrypt';
const KEY_LENGTH = 64;
const SALT_BYTES = 16;

/**
 * Genera un hash con salt usando scrypt (nativo de Node).
 * Formato almacenado: scrypt$<salt hex>$<hash hex>
 */
export function hashPassword(plain) {
  const value = String(plain ?? '');
  if (!value) throw new Error('La contraseña no puede estar vacía.');
  const salt = crypto.randomBytes(SALT_BYTES).toString('hex');
  const hash = crypto.scryptSync(value, salt, KEY_LENGTH).toString('hex');
  return `${PREFIX}$${salt}$${hash}`;
}

export function isPasswordHash(value) {
  return typeof value === 'string' && value.startsWith(`${PREFIX}$`);
}

/**
 * Verifica una contraseña. Acepta hashes scrypt y, solo para migrar
 * bases de datos antiguas, contraseñas en texto plano.
 */
export function verifyPassword(plain, stored) {
  if (!stored) return false;
  if (!isPasswordHash(stored)) return String(plain ?? '') === String(stored);
  const [, salt, hash] = String(stored).split('$');
  if (!salt || !hash) return false;
  const candidate = crypto.scryptSync(String(plain ?? ''), salt, KEY_LENGTH).toString('hex');
  const a = Buffer.from(candidate, 'hex');
  const b = Buffer.from(hash, 'hex');
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}
