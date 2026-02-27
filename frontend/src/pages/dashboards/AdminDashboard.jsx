import React, { useState, useEffect, useCallback } from 'react';
import {
    BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip as RechartsTooltip,
    ResponsiveContainer, PieChart, Pie, Cell, Legend
} from 'recharts';
import apiClient from '../../api/axios';
import DateRangePicker from '../../components/DateRangePicker';
import { formatCurrency } from '../../utils/currency';
import toast from 'react-hot-toast';

// ── Helpers ──────────────────────────────────────────────────────────────────
const today = () => new Date().toISOString().slice(0, 10);
const weekAgo = () => {
    const d = new Date(); const day = d.getDay();
    const mon = new Date(d); mon.setDate(d.getDate() + (day === 0 ? -6 : 1 - day));
    return mon.toISOString().slice(0, 10);
};
const weekEnd = () => {
    const d = new Date(); const day = d.getDay();
    const mon = new Date(d); mon.setDate(d.getDate() + (day === 0 ? -6 : 1 - day));
    const sun = new Date(mon); sun.setDate(mon.getDate() + 6);
    return sun.toISOString().slice(0, 10);
};

const PIE_COLORS = ['#4F46E5', '#10B981', '#F59E0B', '#8B5CF6'];
const statusBadge = (status) => {
    if (status === 'processed') return 'bg-green-100 text-green-700';
    if (status === 'failed') return 'bg-red-100 text-red-700';
    return 'bg-yellow-100 text-yellow-700';
};

// ── Component ─────────────────────────────────────────────────────────────────
const AdminDashboard = () => {
    const [summary, setSummary] = useState(null);
    const [activity, setActivity] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [dateRange, setDateRange] = useState({ start: weekAgo(), end: weekEnd() });

    const fetchData = useCallback(async (range) => {
        setIsLoading(true);
        try {
            const params = `start_date=${range.start}&end_date=${range.end}`;
            const [summaryRes, activityRes] = await Promise.all([
                apiClient.get(`/revenue/summary?${params}`),
                apiClient.get('/revenue/recent-activity'),
            ]);
            if (summaryRes.data.success) setSummary(summaryRes.data.data);
            if (activityRes.data.success) setActivity(activityRes.data.data);
        } catch (err) {
            toast.error('Error loading dashboard data.');
        } finally {
            setIsLoading(false);
        }
    }, []);

    useEffect(() => { fetchData(dateRange); }, []);

    const handleRangeChange = (range) => {
        setDateRange(range);
        fetchData(range);
    };

    // ── Chart data ─────────────────────────────────────────────────────────
    const barData = summary?.by_account?.map(acc => ({
        name: acc.account_name.length > 12 ? acc.account_name.slice(0, 12) + '…' : acc.account_name,
        Gross: parseFloat(acc.gross_eur || 0),
        Profit: parseFloat(acc.admin_profit_eur || 0),
    })) || [];

    const pieData = summary ? [
        { name: 'Admin Profit', value: parseFloat(summary.total_admin_profit_eur || 0) },
        { name: 'Affiliate', value: parseFloat(summary.total_affiliate_share_eur || 0) },
        { name: 'Manager', value: parseFloat(summary.total_manager_share_eur || 0) },
        { name: 'Referrer', value: parseFloat(summary.total_referrer_share_eur || 0) },
    ].filter(d => d.value > 0) : [];

    if (isLoading) return (
        <div className="flex justify-center items-center h-64">
            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-indigo-600" />
        </div>
    );
    if (!summary) return null;

    return (
        <div className="space-y-6 pb-12">

            {/* Header + date filter */}
            <div className="flex flex-col sm:flex-row sm:items-center gap-4 justify-between">
                <h2 className="text-2xl font-bold text-gray-800">Admin Overview</h2>
                <DateRangePicker
                    startDate={dateRange.start}
                    endDate={dateRange.end}
                    onChange={handleRangeChange}
                />
            </div>

            {/* Metric cards */}
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <MetricCard title="Total Gross Revenue" value={formatCurrency(summary.total_gross_eur)} bg="bg-blue-50" text="text-blue-700" icon="💰" />
                <MetricCard title="Net Admin Profit" value={formatCurrency(summary.total_admin_profit_eur)} bg="bg-indigo-50" text="text-indigo-700" icon="📈" />
                <MetricCard title="Affiliate Payout" value={formatCurrency(summary.total_affiliate_share_eur)} bg="bg-emerald-50" text="text-emerald-700" icon="🤝" />
                <MetricCard
                    title="Manager + Referrer"
                    value={formatCurrency((parseFloat(summary.total_manager_share_eur || 0) + parseFloat(summary.total_referrer_share_eur || 0)).toString())}
                    bg="bg-purple-50" text="text-purple-700" icon="👥"
                />
            </div>

            {/* Charts row */}
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {/* Bar chart — takes 2/3 */}
                <div className="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 className="text-base font-semibold text-gray-800 mb-4">Revenue & Profit by Account</h3>
                    {barData.length > 0 ? (
                        <div className="h-64">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={barData} margin={{ top: 4, right: 16, left: 0, bottom: 0 }}>
                                    <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#F3F4F6" />
                                    <XAxis dataKey="name" axisLine={false} tickLine={false} tick={{ fill: '#6B7280', fontSize: 11 }} dy={8} />
                                    <YAxis axisLine={false} tickLine={false} tick={{ fill: '#6B7280', fontSize: 11 }} tickFormatter={v => `€${v}`} />
                                    <RechartsTooltip
                                        cursor={{ fill: '#F9FAFB' }}
                                        contentStyle={{ borderRadius: '8px', border: 'none', boxShadow: '0 4px 16px rgba(0,0,0,0.1)' }}
                                        formatter={v => formatCurrency(v)}
                                    />
                                    <Bar dataKey="Gross" fill="#93C5FD" radius={[4, 4, 0, 0]} name="Gross Revenue" />
                                    <Bar dataKey="Profit" fill="#4F46E5" radius={[4, 4, 0, 0]} name="Admin Profit" />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    ) : (
                        <div className="h-64 flex items-center justify-center text-gray-400 text-sm">No account data for this period</div>
                    )}
                </div>

                {/* Pie chart — takes 1/3 */}
                <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 className="text-base font-semibold text-gray-800 mb-4">Revenue Distribution</h3>
                    {pieData.length > 0 ? (
                        <div className="h-64">
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie
                                        data={pieData}
                                        cx="50%" cy="45%"
                                        innerRadius={55} outerRadius={80}
                                        paddingAngle={3}
                                        dataKey="value"
                                    >
                                        {pieData.map((_, i) => (
                                            <Cell key={i} fill={PIE_COLORS[i % PIE_COLORS.length]} />
                                        ))}
                                    </Pie>
                                    <RechartsTooltip formatter={v => formatCurrency(v)} />
                                    <Legend iconType="circle" iconSize={8} wrapperStyle={{ fontSize: 11 }} />
                                </PieChart>
                            </ResponsiveContainer>
                        </div>
                    ) : (
                        <div className="h-64 flex items-center justify-center text-gray-400 text-sm">No distribution data</div>
                    )}
                </div>
            </div>

            {/* Per-account breakdown table */}
            {summary.by_account?.length > 0 && (
                <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div className="px-6 py-4 border-b border-gray-100">
                        <h3 className="text-base font-semibold text-gray-800">Per-Account Breakdown</h3>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-100 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Account</th>
                                    <th className="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Gross</th>
                                    <th className="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Admin Profit</th>
                                    <th className="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Affiliate</th>
                                    <th className="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Mgr + Ref</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-50">
                                {summary.by_account.map(acc => (
                                    <tr key={acc.account_id} className="hover:bg-gray-50">
                                        <td className="px-6 py-3 font-medium text-gray-900">{acc.account_name}</td>
                                        <td className="px-6 py-3 text-right text-blue-700 font-medium">{formatCurrency(acc.gross_eur)}</td>
                                        <td className="px-6 py-3 text-right text-indigo-700 font-semibold">{formatCurrency(acc.admin_profit_eur)}</td>
                                        <td className="px-6 py-3 text-right text-emerald-700">{formatCurrency(acc.affiliate_eur)}</td>
                                        <td className="px-6 py-3 text-right text-purple-700">{formatCurrency((parseFloat(acc.manager_eur || 0) + parseFloat(acc.referrer_eur || 0)).toString())}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}

            {/* Recent Activity Feed */}
            <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div className="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h3 className="text-base font-semibold text-gray-800">Recent Postback Activity</h3>
                    <span className="text-xs text-gray-400">Last 20 received</span>
                </div>
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-100 text-sm">
                        <thead className="bg-gray-50">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Time</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Code</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Account</th>
                                <th className="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Amount</th>
                                <th className="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">EUR</th>
                                <th className="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-50">
                            {activity.map(log => (
                                <tr key={log.id} className="hover:bg-gray-50">
                                    <td className="px-6 py-3 text-gray-500 whitespace-nowrap">
                                        {new Date(log.received_at).toLocaleString()}
                                    </td>
                                    <td className="px-6 py-3">
                                        <span className="font-mono text-xs bg-indigo-50 text-indigo-700 px-2 py-1 rounded">{log.code}</span>
                                    </td>
                                    <td className="px-6 py-3 text-gray-700">{log.account_name}</td>
                                    <td className="px-6 py-3 text-right font-medium text-gray-900">
                                        {parseFloat(log.amount).toFixed(2)} {log.currency}
                                    </td>
                                    <td className="px-6 py-3 text-right font-semibold text-emerald-700">
                                        {formatCurrency(log.amount_eur)}
                                    </td>
                                    <td className="px-6 py-3 text-center">
                                        <span className={`text-xs px-2 py-0.5 rounded-full font-medium capitalize ${statusBadge(log.status)}`}>
                                            {log.status}
                                        </span>
                                    </td>
                                </tr>
                            ))}
                            {activity.length === 0 && (
                                <tr><td colSpan="6" className="px-6 py-8 text-center text-gray-400">No postback activity yet.</td></tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    );
};

// ── Sub-component ─────────────────────────────────────────────────────────────
const MetricCard = ({ title, value, bg, text, icon }) => (
    <div className={`${bg} rounded-xl p-5 shadow-sm border border-black/5`}>
        <div className="flex items-center justify-between mb-2">
            <span className="text-xs font-semibold text-gray-500 uppercase tracking-wide">{title}</span>
            <span className="text-lg">{icon}</span>
        </div>
        <p className={`text-2xl font-bold ${text}`}>{value}</p>
    </div>
);

export default AdminDashboard;
