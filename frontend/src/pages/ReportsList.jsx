import React, { useState, useEffect } from 'react';
import apiClient from '../api/axios';
import Pagination from '../components/Pagination';
import toast from 'react-hot-toast';

const ReportsList = () => {
    const [reports, setReports] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [isGenerating, setIsGenerating] = useState(false);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0, per_page: 25 });

    const fetchReports = async (page = 1) => {
        try {
            setIsLoading(true);
            const response = await apiClient.get(`/reports/weekly?page=${page}&per_page=25`);
            if (response.data.success) {
                const d = response.data.data;
                setReports(d.data || d);
                if (d.current_page) setPagination({ current_page: d.current_page, last_page: d.last_page, total: d.total, per_page: d.per_page });
            }
        } catch (err) {
            toast.error('Failed to fetch reports.');
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => { fetchReports(); }, []);

    const handleGenerate = async () => {
        setIsGenerating(true);
        try {
            const response = await apiClient.post('/reports/generate');
            if (response.data.success) {
                toast.success(response.data.message || 'Report generated successfully!');
                fetchReports();
            }
        } catch (err) {
            toast.error(err.response?.data?.message || 'Failed to generate report.');
        } finally {
            setIsGenerating(false);
        }
    };

    const handleDownload = async (id, weekStart) => {
        try {
            const response = await apiClient.get(`/reports/weekly/${id}/download`, {
                responseType: 'blob',
            });
            const url = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', `weekly_report_${weekStart}.pdf`);
            document.body.appendChild(link);
            link.click();
            link.parentNode.removeChild(link);
            window.URL.revokeObjectURL(url);
            toast.success('Report downloaded!');
        } catch (err) {
            toast.error('Failed to download report.');
        }
    };

    const statusBadge = (status) => {
        if (status === 'generated') return 'bg-green-100 text-green-800';
        if (status === 'failed') return 'bg-red-100 text-red-800';
        return 'bg-yellow-100 text-yellow-800';
    };

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex justify-between items-center">
                <div>
                    <h2 className="text-2xl font-bold text-gray-800">Weekly Payout Reports</h2>
                    <p className="text-sm text-gray-500 mt-1">Generate and download weekly revenue distribution statements.</p>
                </div>
                <button
                    onClick={handleGenerate}
                    disabled={isGenerating}
                    className="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 transition disabled:opacity-50 flex items-center gap-2"
                >
                    {isGenerating ? (
                        <>
                            <svg className="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"></circle>
                                <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Generating...
                        </>
                    ) : (
                        'Generate Current Week'
                    )}
                </button>
            </div>

            {/* Table */}
            <div className="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                {isLoading ? (
                    <div className="flex justify-center items-center h-32">
                        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Period</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Generated At</th>
                                    <th className="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th className="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Size</th>
                                    <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {reports.map((report) => (
                                    <tr key={report.id} className="hover:bg-gray-50">
                                        <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-indigo-600">
                                            {report.week_start} → {report.week_end}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {report.generated_at
                                                ? new Date(report.generated_at).toLocaleString()
                                                : '—'}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-center">
                                            <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize ${statusBadge(report.status)}`}>
                                                {report.status}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-center text-gray-500">
                                            {report.file_size_kb ? `${report.file_size_kb} KB` : '—'}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-right font-medium">
                                            {report.status === 'generated' && report.file_path ? (
                                                <button
                                                    onClick={() => handleDownload(report.id, report.week_start)}
                                                    className="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-900"
                                                >
                                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                    </svg>
                                                    Download
                                                </button>
                                            ) : (
                                                <span className="text-gray-400 text-xs">No file</span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {reports.length === 0 && (
                                    <tr>
                                        <td colSpan="5" className="px-6 py-8 text-center text-gray-500">
                                            No reports yet. Click "Generate Current Week" to create the first report.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                )}
                <Pagination
                    currentPage={pagination.current_page}
                    lastPage={pagination.last_page}
                    total={pagination.total}
                    perPage={pagination.per_page}
                    onPageChange={(p) => fetchReports(p)}
                />
            </div>
        </div>
    );
};

export default ReportsList;
