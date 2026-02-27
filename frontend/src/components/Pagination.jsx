import React from 'react';

/**
 * Reusable Pagination component.
 * Compatible with Laravel's paginate() response format.
 *
 * Props:
 *   currentPage  {number}    - Active page (1-indexed)
 *   lastPage     {number}    - Total pages
 *   total        {number}    - Total records
 *   perPage      {number}    - Records per page
 *   onPageChange {function}  - Called with new page number
 */
const Pagination = ({ currentPage, lastPage, total, perPage, onPageChange }) => {
    if (!lastPage || lastPage <= 1) return null;

    const from = (currentPage - 1) * perPage + 1;
    const to = Math.min(currentPage * perPage, total);

    // Build page number array with ellipsis: [1, ..., 4, 5, 6, ..., 20]
    const buildPages = () => {
        if (lastPage <= 7) return Array.from({ length: lastPage }, (_, i) => i + 1);
        const pages = [];
        pages.push(1);
        if (currentPage > 3) pages.push('...');
        for (let p = Math.max(2, currentPage - 1); p <= Math.min(lastPage - 1, currentPage + 1); p++) {
            pages.push(p);
        }
        if (currentPage < lastPage - 2) pages.push('...');
        pages.push(lastPage);
        return pages;
    };

    const pages = buildPages();

    const btnBase = 'inline-flex items-center justify-center w-9 h-9 text-sm rounded-md transition-colors font-medium';
    const btnActive = 'bg-indigo-600 text-white shadow-sm';
    const btnDefault = 'text-gray-700 hover:bg-gray-100 border border-gray-200';
    const btnDisabled = 'text-gray-300 cursor-not-allowed border border-gray-100';

    return (
        <div className="flex items-center justify-between px-4 py-3 bg-white border-t border-gray-200 sm:px-6">
            {/* Left: record info */}
            <div className="hidden sm:block text-sm text-gray-500">
                Showing <span className="font-medium text-gray-900">{from}</span>–
                <span className="font-medium text-gray-900">{to}</span> of{' '}
                <span className="font-medium text-gray-900">{total}</span> results
            </div>

            {/* Right: page controls */}
            <div className="flex items-center gap-1">
                {/* Prev */}
                <button
                    onClick={() => onPageChange(currentPage - 1)}
                    disabled={currentPage === 1}
                    className={`${btnBase} px-3 ${currentPage === 1 ? btnDisabled : btnDefault}`}
                    aria-label="Previous page"
                >
                    ‹
                </button>

                {pages.map((p, i) =>
                    p === '...'
                        ? <span key={`ellipsis-${i}`} className="w-9 text-center text-gray-400 text-sm">…</span>
                        : <button
                            key={p}
                            onClick={() => onPageChange(p)}
                            className={`${btnBase} ${p === currentPage ? btnActive : btnDefault}`}
                            aria-label={`Page ${p}`}
                            aria-current={p === currentPage ? 'page' : undefined}
                        >
                            {p}
                        </button>
                )}

                {/* Next */}
                <button
                    onClick={() => onPageChange(currentPage + 1)}
                    disabled={currentPage === lastPage}
                    className={`${btnBase} px-3 ${currentPage === lastPage ? btnDisabled : btnDefault}`}
                    aria-label="Next page"
                >
                    ›
                </button>
            </div>
        </div>
    );
};

export default Pagination;
