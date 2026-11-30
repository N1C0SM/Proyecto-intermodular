import { Link } from 'react-router-dom';
import { Compass } from 'lucide-react';
import { PageHeader } from '../components/ui.jsx';

export default function NotFound() {
  return (
    <div className="page">
      <PageHeader title="Página no encontrada" subtitle="La ruta solicitada no existe en VulnFollowUp" />
      <div className="empty-state empty-state--large">
        <Compass size={44} />
        <p>Comprueba la dirección o vuelve al panel principal.</p>
        <Link className="btn btn--primary" to="/dashboard">Ir al dashboard</Link>
      </div>
    </div>
  );
}
