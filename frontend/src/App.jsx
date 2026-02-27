import React from 'react';
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { Toaster } from 'react-hot-toast';

// Layout & Guards
import ProtectedRoute from './components/layout/ProtectedRoute';
import RoleGuard from './components/layout/RoleGuard';
import Layout from './components/layout/Layout';

// Pages
import Login from './pages/Login';
import DashboardRouter from './pages/DashboardRouter';
// We'll create simple placeholders for these and build them out in subsequent tasks
import AccountsList from './pages/AccountsList';
import TrackingCodesList from './pages/TrackingCodesList';
import UsersList from './pages/UsersList';
import CommissionRulesList from './pages/CommissionRulesList';
import ReportsList from './pages/ReportsList';

function App() {
  return (
    <>
      <Toaster position="top-right" />
      <BrowserRouter>
        <Routes>
          <Route path="/login" element={<Login />} />

          {/* Protected Routes */}
          <Route element={<ProtectedRoute />}>
            <Route path="/" element={<Layout />}>

              {/* Dynamic Dashboard based on User Role */}
              <Route index element={<DashboardRouter />} />

              {/* Admin & Manager Routes */}
              <Route element={<RoleGuard allowedRoles={['admin', 'manager']} />}>
                <Route path="accounts" element={<AccountsList />} />
                <Route path="tracking-codes" element={<TrackingCodesList />} />
              </Route>

              {/* Admin Only Routes */}
              <Route element={<RoleGuard allowedRoles={['admin']} />}>
                <Route path="users" element={<UsersList />} />
                <Route path="commission-rules" element={<CommissionRulesList />} />
                <Route path="reports" element={<ReportsList />} />
              </Route>

              {/* Fallback */}
              <Route path="*" element={<Navigate to="/" replace />} />
            </Route>
          </Route>
        </Routes>
      </BrowserRouter>
    </>
  );
}

export default App;
