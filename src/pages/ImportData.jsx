import { useRef, useState } from 'react';
import { UploadCloud, FileJson, CheckCircle2, AlertCircle, Download, RefreshCw } from 'lucide-react';
import { api } from '../api/client.js';
import { useToast } from '../context/ToastContext.jsx';
import { PageHeader, Alert } from '../components/ui.jsx';
import { errorMessages } from '../utils/format.js';

const MAX_SIZE = 5 * 1024 * 1024;

export default function ImportData() {
  const { showToast } = useToast();
  const inputRef = useRef(null);
  const [file, setFile] = useState(null);
  const [preview, setPreview] = useState(null);
  const [localError, setLocalError] = useState('');
  const [result, setResult] = useState(null);
  const [errors, setErrors] = useState([]);
  const [busy, setBusy] = useState(false);
  const [dragging, setDragging] = useState(false);

  const selectFile = async (selected) => {
    setResult(null);
    setErrors([]);
    setLocalError('');
    setPreview(null);
    if (!selected) { setFile(null); return; }
    if (!selected.name.toLowerCase().endsWith('.json')) {
      setLocalError('El fichero debe tener extensión .json.');
      setFile(null);
      return;
    }
    if (selected.size > MAX_SIZE) {
      setLocalError('El fichero supera el tamaño máximo de 5 MB.');
      setFile(null);
      return;
    }
    try {
      const parsed = JSON.parse(await selected.text());
      const items = Array.isArray(parsed) ? parsed : parsed?.vulnerabilities;
      if (!Array.isArray(items) || !items.length) throw new Error('El JSON debe contener un array de vulnerabilidades.');
      setPreview({ count: items.length, identifiers: items.slice(0, 5).map((item) => item.identifier ?? item.id ?? 'Sin identificador') });
      setFile(selected);
    } catch (err) {
      setLocalError(`JSON no válido: ${err.message}`);
      setFile(null);
    }
  };

  const onDrop = (event) => {
    event.preventDefault();
    setDragging(false);
    selectFile(event.dataTransfer.files?.[0]);
  };

  const upload = async () => {
    if (!file) return;
    setBusy(true);
    setResult(null);
    setErrors([]);
    try {
      const body = new FormData();
      body.append('json_file', file);
      const data = await api('/import', { method: 'POST', body });
      setResult(data);
      showToast(`${data.imported} vulnerabilidades importadas correctamente.`);
      setFile(null);
      setPreview(null);
      if (inputRef.current) inputRef.current.value = '';
    } catch (err) {
      setErrors(errorMessages(err));
      showToast('La importación no se completó. Revisa los errores.', 'error');
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="page">
      <PageHeader breadcrumb="Gestión / Importar datos" title="Importar datos" subtitle="Carga masiva de vulnerabilidades desde un fichero JSON" />

      {result && <Alert type="success" title={`Importación completada: ${result.imported} registros`}>Los datos ya están disponibles en el dashboard y en el listado de vulnerabilidades.</Alert>}
      {errors.length > 0 && <Alert type="error" title="No se importó ningún registro">
        <ul className="error-list">{errors.map((e, i) => <li key={i}>{e}</li>)}</ul>
      </Alert>}

      <div className="import-layout">
        <section className="panel">
          <div className="panel__header"><div><h2>Selecciona el fichero</h2><p>Arrastra el JSON o haz clic para buscarlo</p></div></div>
          <div className="panel__body">
            <div
              className={`upload-area ${dragging ? 'upload-area--drag' : ''} ${file ? 'upload-area--ready' : ''}`}
              onDragOver={(e) => { e.preventDefault(); setDragging(true); }}
              onDragLeave={() => setDragging(false)}
              onDrop={onDrop}
              onClick={() => inputRef.current?.click()}
              role="button"
              tabIndex={0}
              onKeyDown={(e) => (e.key === 'Enter' || e.key === ' ') && inputRef.current?.click()}
            >
              <input ref={inputRef} type="file" accept=".json,application/json" hidden onChange={(e) => selectFile(e.target.files?.[0])} />
              {file ? <CheckCircle2 size={38} className="upload-area__icon upload-area__icon--ok" /> : <UploadCloud size={38} className="upload-area__icon" />}
              <strong>{file ? file.name : 'Arrastra aquí tu fichero JSON'}</strong>
              <span>{file ? `${(file.size / 1024).toFixed(1)} KB · ${preview?.count} vulnerabilidades detectadas` : 'o haz clic para seleccionarlo · máx. 5 MB'}</span>
            </div>
            {localError && <p className="inline-error"><AlertCircle size={16} /> {localError}</p>}
            {preview && <div className="preview-box"><strong>Vista previa</strong><p>{preview.count} registros · primeros identificadores: {preview.identifiers.join(', ')}</p></div>}
            <div className="upload-actions">
              <button className="btn btn--ghost" onClick={() => selectFile(null)} disabled={!file || busy}><RefreshCw size={15} /> Quitar</button>
              <button className="btn btn--primary" onClick={upload} disabled={!file || busy}>{busy ? 'Importando…' : <><UploadCloud size={16} /> Importar {preview?.count ?? ''} registros</>}</button>
            </div>
          </div>
        </section>

        <aside className="import-side">
          <section className="panel">
            <div className="panel__header"><div><h2>Requisitos del JSON</h2><p>Formato aceptado por la API</p></div></div>
            <div className="panel__body">
              <ul className="requirement-list">
                <li><strong>Obligatorios:</strong> identificador, título, descripción, tipo, origen, versión CVSS, vector Base, puntuación y responsable.</li>
                <li><strong>Versión:</strong> 3.1 o 4.0, coherente con el prefijo del vector.</li>
                <li><strong>Puntuación:</strong> número entre 0 y 10. La severidad se calcula y valida automáticamente.</li>
                <li><strong>Activos:</strong> al menos un activo existente vinculado a cada vulnerabilidad.</li>
                <li><strong>Control de errores:</strong> si algún registro falla, no se guarda ninguno.</li>
              </ul>
              <a className="btn btn--ghost btn--block" href="/ejemplo-importacion.json" download><Download size={16} /> Descargar JSON de ejemplo</a>
            </div>
          </section>
          <section className="panel">
            <div className="panel__header"><div><h2>Ejemplo</h2><p>Un registro mínimo</p></div><FileJson size={18} /></div>
            <div className="panel__body"><pre className="code-example">{`[
  {
    "identifier": "CVE-2026-2001",
    "title": "Ejemplo de vulnerabilidad",
    "description": "Descripción del riesgo",
    "type": "Inyección SQL",
    "source": "NVD",
    "published_date": "2026-07-01",
    "cvss_version": "3.1",
    "vector": "CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H",
    "score": 9.8,
    "severity": "CRITICA",
    "status": "ABIERTA",
    "owner": "Carlos Rodríguez",
    "assetIds": [1, 2]
  }
]`}</pre></div>
          </section>
        </aside>
      </div>
    </div>
  );
}
