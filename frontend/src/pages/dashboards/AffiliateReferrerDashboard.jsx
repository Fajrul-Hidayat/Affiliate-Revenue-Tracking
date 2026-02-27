import React, { useState, useEffect, useCallback } from 'react';
import apiClient from '../../api/axios';
import DateRangePicker from '../../components/DateRangePicker';
import { formatCurrency } from '../../utils/currency';
import { useAuthStore } from '../../store/authStore';
import toast from 'react-hot-toast';

const getThisWeek = () => {
    const now = new Date(); const day = now.getDay();
    const mon = new Date(now); mon.setDate(now.getDate() + (day === 0 ? -6 : 1 - day));
    const sun = new Date(mon); sun.setDate(mon.getDate() + 6);
    return { start: mon.toISOString().slice(0, 10), end: sun.toISOString().slice(0, 10) };
};

const AffiliateReferrerDashboard = ({ dashboardType }) => {
    const [summary, setSummary] = useState(null);
    const [distributions, setDistributions] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [dateRange, setDateRange] = useState(getThisWeek());

    const user = useAuthStore(state => state.user);

    const title = dashboardType === 'affiliate' ? 'Affiliate Overview' : 'Referrer Overview';
    const roleShareKey = dashboardType === 'affiliate' ? 'total_affiliate_share_eur' : 'total_referrer_share_eur';
    const accentClass = dashboardType === 'affiliate'
        ? 'from-indigo-500 to-purple-600'
        : 'from-emerald-500 to-teal-600';

    const fetchData = useCallback(async (range) => {
        setIsLoading(true);
        try {
            const params = `start_date=${range.start}&end_date=${range.end}`;
            const [summaryRes, distsRes] = await Promise.all([
                apiClient.get(`/revenue/summary?${params}`),
                apiClient.get(`/revenue/distributions?${params}&per_page=25`),
            ]);
            if (summaryRes.data.success) setSummary(summaryRes.data.data);
            if (distsRes.data.success) setDistributions(distsRes.data.data?.data || []);
        } catch (err) {
            toast.error('Error loading dashboard.');
        } finally {
            setIsLoading(false);
        }
    }, []);

    useEffect(() => { fetchData(dateRange); }, []);

    const handleRangeChange = (range) => { setDateRange(range); fetchData(range); };

    if (isLoading) return (
        <div className="flex justify-center items-center h-64">
            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-indigo-600" />
        </div>
    );
    if (!summary) return null;

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex flex-col sm:flex-row sm:items-center gap-4 justify-between">
                <h2 className="text-2xl font-bold text-gray-800">{title}</h2>
                <DateRangePicker startDate={dateRange.start} endDate={dateRange.end} onChange={handleRangeChange} />
            </div>

            {/* Earnings hero card */}
            <div className={`bg-gradient-to-r ${accentClass} rounded-xl p-8 shadow-md text-white max-w-2xl`}>
                <div className="flex items-center space-x-4 mb-3">
                    <div className="bg-white/20 p-3 rounded-full">
                        <svg xmlns="http://www.w3.org/2000/svg" className="h-7 w-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 className="text-white/80 font-medium uppercase tracking-wider text-sm">My Total Earnings</h3>
                        <p className="text-4xl font-bold tracking-tight mt-1">
                            {formatCurrency(summary[roleShareKey] ?? summary.my_share_eur ?? '0.0000')}
                        </p>
                    </div>
                </div>
                <p className="text-white/70 text-sm border-t border-white/20 pt-3">
                    Period: <strong>{dateRange.start}</strong> to <strong>{dateRange.end}</strong>
                </p>
            </div>

            {/* Revenue log table */}
            <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden max-w-3xl">
                <div className="px-6 py-4 border-b border-gray-100">
                    <h3 className="text-base font-semibold text-gray-800">My Revenue Log</h3>
                </div>
                <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-gray-100 text-sm">
                        <thead className="bg-gray-50">
                            <tr>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Postback Ref.</th>
                                <th className="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Gross (EUR)</th>
                                <th className="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">My Cut</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-50">
                            {distributions.map(dist => (
                                <tr key={dist.id} className="hover:bg-gray-50">
                                    <td className="px-6 py-3 text-gray-500 whitespace-nowrap">
                                        {new Date(dist.calculated_at).toLocaleDateString()}
                                    </td>
                                    <td className="px-6 py-3">
                                        <span className="font-mono text-xs bg-indigo-50 text-indigo-700 px-2 py-1 rounded">
                                            #{dist.postback_log_id}
                                        </span>
                                    </td>
                                    <td className="px-6 py-3 text-gray-700">
                                        {formatCurrency(dist.gross_revenue_eur)}
                                    </td>
                                    <td className="px-6 py-3 text-right font-semibold text-emerald-700">
                                        {formatCurrency(dist.share_amount_eur)}
                                    </td>
                                </tr>
                            ))}
                            {distributions.length === 0 && (
                                <tr>
                                    <td colSpan="4" className="px-6 py-8 text-center text-gray-400">
                                        No tracked commissions in this period.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    );
};

export default AffiliateReferrerDashboard;
