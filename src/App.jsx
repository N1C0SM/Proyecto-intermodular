import { Navigate, Route, Routes } from 'react-router-dom';
import { LoaderCircle } from 'lucide-react';
import { useAuth } from './context/AuthContext.jsx';
import Layout from './components/Layout.jsx';
import Login from './pages/Login.jsx';
import Dashboard from './pages/Dashboard.jsx';
import Vulnerabilities from './pages/Vulnerabilities.jsx';
import Assets from './pages/Assets.jsx';
import Providers from './pages/Providers.jsx';
import ImportData from './pages/ImportData.jsx';
import Users from './pages/Users.jsx';
import Audit from './pages/Audit.jsx';
import Settings from './pages/Settings.jsx';
import NotFound from './pages/NotFound.jsx';

function ProtectedRoute({ children, roles }) {
  const { user, loading, hasRole } = useAuth();
  if (loading) {
    return <div className="app-loading"><LoaderCircle className="spin" size={32} /><p>Cargando VulnFollowUp…</p></div>;
  }
  if (!user) return <Navigate to="/login" replace />;
  if (roles && !hasRole(...roles)) return <Navigate to="/dashboard" replace />;
  return children;
}

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<Login />} />
      <Route
        element={
          <ProtectedRoute>
            <Layout />
          </ProtectedRoute>
        }
      >
        <Route path="/dashboard" element={<Dashboard />} />
        <Route path="/vulnerabilidades" element={<Vulnerabilities />} />
        <Route path="/activos" element={<Assets />} />
        <Route path="/proveedores" element={<Providers />} />
        <Route path="/importar" element={<ProtectedRoute roles={['ADMIN', 'ANALYST']}><ImportData /></ProtectedRoute>} />
        <Route path="/usuarios" element={<ProtectedRoute roles={['ADMIN']}><Users /></ProtectedRoute>} />
        <Route path="/auditoria" element={<Audit />} />
        <Route path="/configuracion" element={<ProtectedRoute roles={['ADMIN']}><Settings /></ProtectedRoute>} />
        <Route path="/" element={<Navigate to="/dashboard" replace />} />
        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  );
}
