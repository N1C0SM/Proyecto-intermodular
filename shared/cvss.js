import { SEVERITY_LABELS } from './constants.js';

/** Devuelve la severidad CVSS Base según la escala cualitativa del proyecto. */
export function severityFromScore(score) {
  const value = Number(score);
  if (!Number.isFinite(value) || value < 0 || value > 10) return null;
  if (value === 0) return 'NINGUNA';
  if (value < 4) return 'BAJA';
  if (value < 7) return 'MEDIA';
  if (value < 9) return 'ALTA';
  return 'CRITICA';
}

export function severityLabel(severity) {
  return SEVERITY_LABELS[severity] ?? severity ?? '—';
}

const BASE_METRICS = {
  '3.1': ['AV', 'AC', 'PR', 'UI', 'S', 'C', 'I', 'A'],
  '4.0': ['AV', 'AC', 'AT', 'PR', 'UI', 'S', 'C', 'I', 'A'],
};

/**
 * Valida la coherencia entre versión, vector y puntuación Base.
 * No calcula la fórmula CVSS: comprueba que los tres datos puedan corresponder.
 */
export function validateCvss({ cvssVersion, vector, score, severity }, { requireSeverity = false } = {}) {
  const errors = [];
  const version = String(cvssVersion ?? '').trim();

  if (!['3.1', '4.0'].includes(version)) {
    errors.push('La versión CVSS debe ser 3.1 o 4.0.');
  }

  const rawVector = String(vector ?? '').trim();
  if (!rawVector) {
    errors.push('El vector Base es obligatorio.');
  } else if (!rawVector.startsWith(`CVSS:${version}/`)) {
    errors.push(`El vector debe empezar por CVSS:${version}/`);
  } else {
    const metrics = rawVector.split('/').slice(1);
    const keys = metrics.map((metric) => metric.split(':')[0]);
    const required = BASE_METRICS[version] ?? BASE_METRICS['3.1'];
    const missing = required.filter((metric) => !keys.includes(metric));
    if (metrics.length < required.length || missing.length) {
      errors.push(`Faltan métricas Base obligatorias: ${missing.join(', ')}.`);
    }
    if (new Set(keys).size !== keys.length) {
      errors.push('El vector contiene métricas duplicadas.');
    }
  }

  const numericScore = Number(score);
  if (score === '' || score === null || score === undefined || !Number.isFinite(numericScore)) {
    errors.push('La puntuación Base debe ser un número.');
  } else if (numericScore < 0 || numericScore > 10) {
    errors.push('La puntuación Base debe estar entre 0 y 10.');
  }

  const expected = severityFromScore(numericScore);
  if (requireSeverity && (!severity || String(severity).toUpperCase() !== expected)) {
    errors.push(`La severidad no coincide con la puntuación (${severityLabel(expected)}).`);
  }

  return { valid: errors.length === 0, errors, severity: expected };
}
