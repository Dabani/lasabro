import { Center, Loader } from '@mantine/core';
import type { ReactElement } from 'react';
import { Navigate, Route, Routes, useLocation } from 'react-router-dom';
import { useAuth } from '@lasabro/ui/auth/AuthContext';
import { layouts } from './layouts';
import type { Permission } from '@lasabro/kit';
import { useKit } from '@lasabro/kit-react';
import { RequirePermission } from './components/RequirePermission';
import { RouteBoundary } from './components/RouteBoundary';
import { page } from '@lasabro/ui/lib/lazyPage';
import { ActivatePage, ForgotPasswordPage, ResetPasswordPage } from './pages/PasswordPages';
import { NoActivePlugins } from '@/components/NoActivePlugins';

const LoginPage = page(() => import('./pages/LoginPage'), 'LoginPage');
const NotFoundPage = page(() => import('@lasabro/ui/pages/ErrorPages'), 'NotFoundPage');

/** The shell of a new edition: sign-in, password links, then whatever the active plugins mount. Add edition-specific public routes here. */
export default function App() {
  const { me, loading } = useAuth();
  const { pathname } = useLocation();
  const { resolved, theme, pluginsReady } = useKit();

  if (loading) return <Center h="100dvh"><Loader /></Center>;

  if (pathname === '/activate' || pathname === '/reset-password') {
    return (
      <RouteBoundary><Routes>
        <Route path="/activate" element={<ActivatePage />} />
        <Route path="/reset-password" element={<ResetPasswordPage />} />
      </Routes></RouteBoundary>
    );
  }

  if (!me) {
    return (
      <RouteBoundary><Routes>
        <Route path="/login" element={<LoginPage />} />
        <Route path="/forgot-password" element={<ForgotPasswordPage />} />
        <Route path="*" element={<Navigate to="/login" replace />} />
      </Routes></RouteBoundary>
    );
  }

  if (!pluginsReady) return <Center h="100dvh"><Loader /></Center>;
  if (resolved.routes.length === 0) return <NoActivePlugins />;

  const guard = (perm: Permission | undefined, el: ReactElement) =>
    perm === undefined ? el : <RequirePermission permission={perm as string | string[]}>{el}</RequirePermission>;
  const Layout = layouts[theme.tokens.layout] ?? layouts.sidebar;

  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<Navigate to="/dashboard" replace />} />
        {resolved.routes.map((r) => <Route key={r.path} path={r.path} element={guard(r.permission, <r.component />)} />)}
        <Route path="/login" element={<Navigate to="/dashboard" replace />} />
        <Route path="*" element={<NotFoundPage />} />
      </Route>
    </Routes>
  );
}
