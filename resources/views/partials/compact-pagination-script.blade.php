<script>
window.kmsBuildPageRange = window.kmsBuildPageRange || function (currentPage, totalPages, siblings = 2) {
    const side = Math.max(1, Number(siblings) || 2);
    const maxDirect = side === 1 ? 6 : 9;
    const edgeSpan = side === 1 ? 3 : 5;
    const pages = [];
    if (totalPages <= maxDirect) {
        for (let p = 1; p <= totalPages; p++) pages.push(p);
        return pages;
    }

    pages.push(1);
    let winStart = Math.max(2, currentPage - side);
    let winEnd = Math.min(totalPages - 1, currentPage + side);

    if (currentPage <= side + 2) {
        winEnd = Math.max(winEnd, Math.min(totalPages - 1, edgeSpan));
    }
    if (currentPage >= totalPages - (side + 1)) {
        winStart = Math.min(winStart, Math.max(2, totalPages - (edgeSpan - 1)));
    }

    if (winStart > 3) {
        if (side >= 2 && (winStart - 2) >= 20) {
            pages.push('...');
            pages.push(Math.floor((1 + winStart) / 2));
        }
        pages.push('...');
    } else if (winStart === 3) {
        pages.push(2);
    }

    for (let p = winStart; p <= winEnd; p++) {
        pages.push(p);
    }

    if (winEnd < totalPages - 2) {
        pages.push('...');
        if (side >= 2 && ((totalPages - 1) - winEnd) >= 20) {
            pages.push(Math.floor((winEnd + totalPages) / 2));
            pages.push('...');
        }
    } else if (winEnd === totalPages - 2) {
        pages.push(totalPages - 1);
    }

    pages.push(totalPages);
    return pages;
};
</script>
