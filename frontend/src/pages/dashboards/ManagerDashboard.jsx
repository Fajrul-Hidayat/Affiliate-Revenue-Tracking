import React, { useState, useEffect, useCallback } from 'react';
import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip as RechartsTooltip, ResponsiveContainer } from 'recharts';
import apiClient from '../../api/axios';
import DateRangePicker from '../../components/DateRangePicker';
import { formatCurrency } from '../../utils/currency';
import toast from 'react-hot-toast';

// ── Default to this week ─────────────────────────────────────────────────────
const getThisWeek = () => {
    const now = new Date(); const day = now.getDay();
    const mon = new Date(now); mon.setDate(now.getDate() + (day === 0 ? -6 : 1 - day));
    const sun = new Date(mon); sun.setDate(mon.getDate() + 6);
    return {
        start: mon.toISOString().slice(0, 10),
        end: sun.toISOString().slice(0, 10),
    };
};

const ManagerDashboard = () => {
    const [summary, setSummary] = useState(null);
    const [isLoading, setIsLoading] = useState(true);
    const [dateRange, setDateRange] = useState(getThisWeek());

    const fetchData = useCallback(async (range) => {
        setIsLoading(true);
        try {
            const [summaryRes, distsRes] = await Promise.all([
                apiClient.get(`/revenue/summary?start_date=${range.start}&end_date=${range.end}`),
                apiClient.get(`/revenue/distributions?start_date=${range.start}&end_date=${range.end}&per_page=10`),
            ]);
            if (summaryRes.data.success) setSummary({ ...summaryRes.data.data, distributions: distsRes.data.data?.data ?? [] });
        } catch (err) {
            toast.error('Error loading dashboard.');
        } finally {
            setIsLoading(false);
        }
    }, []);

    useEffect(() => { fetchData(dateRange); }, []);

    const handleRangeChange = (range) => { setDateRange(range); fetchData(range); };

    const barData = summary?.by_account?.map(acc => ({
        name: acc.account_name.length > 14 ? acc.account_name.slice(0, 14) + '…' : acc.account_name,
        Gross: parseFloat(acc.gross_eur || 0),
    })) || [];

    if (isLoading) return (
        <div className="flex justify-center items-center h-64">
            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-indigo-600" />
        </div>
    );
    if (!summary) return null;

    return (
        <div className="space-y-6 pb-12">
            {/* Header */}
            <div className="flex flex-col sm:flex-row sm:items-center gap-4 justify-between">
                <h2 className="text-2xl font-bold text-gray-800">Manager Overview</h2>
                <DateRangePicker startDate={dateRange.start} endDate={dateRange.end} onChange={handleRangeChange} />
            </div>

            {/* Metric cards */}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4 max-w-2xl">
                <div className="bg-blue-50 rounded-xl p-5 shadow-sm border border-black/5">
                    <p className="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Assigned Accounts Gross</p>
                    <p className="text-2xl font-bold text-blue-700">{formatCurrency(summary.total_gross_eur)}</p>
                </div>
                <div className="bg-purple-50 rounded-xl p-5 shadow-sm border border-black/5">
                    <p className="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">My Manager Earnings</p>
                    <p className="text-2xl font-bold text-purple-700">{formatCurrency(summary.my_share_eur)}</p>
                </div>
            </div>

            {/* Bar chart */}
            <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 className="text-base font-semibold text-gray-800 mb-4">Assigned Accounts Revenue</h3>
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
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                ) : (
                    <div className="h-40 flex items-center justify-center text-gray-400 text-sm">No data for this period</div>
                )}
            </div>

            {/* Recent distributions */}
            <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div className="px-6 py-4 border-b border-gray-100">
                    <h3 className="text-base font-semibold text-gray-800">Recent Distributions</h3>
                </div>
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-100 text-sm">
                        <thead className="bg-gray-50">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Tracking Code</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Payee</th>
                                <th className="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Share</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-50">
                            {(summary.distributions || []).map(dist => (
                                <tr key={dist.id} className="hover:bg-gray-50">
                                    <td className="px-6 py-3 text-gray-500">{new Date(dist.calculated_at).toLocaleDateString()}</td>
                                    <td className="px-6 py-3">
                                        <span className="font-mono text-xs bg-indigo-50 text-indigo-700 px-2 py-1 rounded">
                                            {dist.postback_log?.tracking_code?.code ?? `#${dist.postback_log_id}`}
                                        </span>
                                    </td>
                                    <td className="px-6 py-3">
                                        <div className="text-gray-900">{dist.payee?.name ?? '—'}</div>
                                        <div className="text-xs text-indigo-600 capitalize">{dist.payee_role}</div>
                                    </td>
                                    <td className="px-6 py-3 text-right font-semibold text-emerald-700">{formatCurrency(dist.share_amount_eur)}</td>
                                </tr>
                            ))}
                            {(summary.distributions || []).length === 0 && (
                                <tr><td colSpan="4" className="px-6 py-8 text-center text-gray-400">No distributions yet for this period.</td></tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    );
};

export default ManagerDashboard;
