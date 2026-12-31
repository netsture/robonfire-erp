<style>
    body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; padding: 1.75rem; background: #fff; color: #000000; }
    .invoice-card { max-width: 1120px; margin: 0 auto; border: 1px solid #000000; padding: 1.5rem; border-radius: 0.75rem; color: #000000; --bs-border-color: #000000; }
    .invoice-card .text-muted,
    .invoice-card .text-dark,
    .invoice-card td,
    .invoice-card th,
    .invoice-card .report-summary-box,
    .invoice-card .report-footer {
        color: #000000 !important;
    }
    .invoice-card .badge.bg-success,
    .invoice-card .badge.bg-danger,
    .invoice-card .badge.bg-primary,
    .invoice-card .badge.bg-info,
    .invoice-card .badge.bg-secondary {
        color: #ffffff !important;
    }
    .invoice-card .border,
    .invoice-card .border-top,
    .invoice-card .border-bottom,
    .invoice-card .border-start,
    .invoice-card .border-end,
    .invoice-card hr,
    .report-summary-box,
    .report-summary-box .border-start,
    .report-summary-box .border-end,
    .report-table,
    .report-table thead,
    .report-table tbody,
    .report-table tfoot,
    .report-table tr,
    .report-table th,
    .report-table td,
    .report-table .table-light,
    .invoice-card .table-bordered,
    .invoice-card .table-bordered thead,
    .invoice-card .table-bordered tbody,
    .invoice-card .table-bordered tfoot,
    .invoice-card .table-bordered tr,
    .invoice-card .table-bordered th,
    .invoice-card .table-bordered td,
    .invoice-card .table-bordered .table-light,
    .report-footer {
        border-color: #000000 !important;
    }
    .report-table,
    .invoice-card .table-bordered {
        --bs-table-border-color: #000000 !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
        empty-cells: show !important;
        border: 0 !important;
        width: 100%;
    }
    .report-table thead,
    .report-table tbody,
    .report-table tfoot,
    .report-table tr,
    .invoice-card .table-bordered thead,
    .invoice-card .table-bordered tbody,
    .invoice-card .table-bordered tfoot,
    .invoice-card .table-bordered tr {
        border: 0 !important;
    }
    .report-table th,
    .invoice-card .table-bordered th {
        border-top: 1px solid #000000 !important;
        border-bottom: 1px solid #000000 !important;
        border-right: 1px solid #000000 !important;
        border-left: 0 !important;
        box-shadow: none !important;
    }
    .report-table td,
    .invoice-card .table-bordered td {
        border-top: 0 !important;
        border-bottom: 1px solid #000000 !important;
        border-right: 1px solid #000000 !important;
        border-left: 0 !important;
        box-shadow: none !important;
    }
    .report-table th:first-child,
    .report-table td:first-child,
    .invoice-card .table-bordered th:first-child,
    .invoice-card .table-bordered td:first-child {
        border-left: 1px solid #000000 !important;
    }
    .report-table:not(:has(thead)) tbody tr:first-child td,
    .invoice-card .table-bordered:not(:has(thead)) tbody tr:first-child td {
        border-top: 1px solid #000000 !important;
    }
    .report-table thead.table-light th,
    .report-table tfoot.table-light td,
    .invoice-card .table-bordered thead.table-light th,
    .invoice-card .table-bordered tfoot.table-light td,
    .invoice-card .table-bordered tr.table-light td {
        background-color: #f8f9fa !important;
    }
    .report-table td, .report-table th,
    .invoice-card .table-bordered td, .invoice-card .table-bordered th {
        padding: 0.32rem 0.45rem;
        font-size: 11.5px;
        line-height: 1.2;
    }
    .report-table th,
    .invoice-card .table-bordered th {
        white-space: normal;
        overflow-wrap: break-word;
    }
    .report-table td,
    .invoice-card .table-bordered td {
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    .report-table td.text-nowrap,
    .invoice-card .table-bordered td.text-nowrap {
        white-space: nowrap !important;
        overflow-wrap: normal !important;
        word-break: normal !important;
    }
    .report-summary-row {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    .report-summary-row > .col-12 {
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    .report-summary-box > .row {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    .report-summary-box > .row > .col,
    .report-summary-box > .row > [class*="col-"] {
        flex: 1 1 0% !important;
        width: auto !important;
        max-width: none !important;
        white-space: nowrap !important;
        padding-left: 0.35rem !important;
        padding-right: 0.35rem !important;
    }
    .project-overview-box > .row {
        display: flex !important;
        flex-wrap: nowrap !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    .project-overview-box > .row > [class*="col-"] {
        flex: 1 1 0% !important;
        width: auto !important;
        max-width: none !important;
        overflow-wrap: break-word;
    }
    .project-overview-box .overview-label {
        font-size: 10.5px;
        letter-spacing: 0.03em;
        margin-bottom: 0.15rem;
    }
    .project-overview-box .overview-value {
        font-size: 13px;
    }
    .invoice-header-bg {
        background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
        background-color: #0f172a;
        color: #ffffff;
        padding: 1rem 1.25rem;
        border-radius: 0.5rem;
        margin-bottom: 1rem;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .invoice-header-bg h3,
    .invoice-header-bg h4,
    .invoice-header-bg span {
        color: #ffffff !important;
        opacity: 1 !important;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 6mm 8mm;
        }
        *, ::after, ::before {
            box-sizing: border-box !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        .no-print { display: none !important; }
        body { padding: 0 !important; margin: 0 !important; background: #fff !important; color: #000000 !important; font-size: 10px !important; }
        .invoice-card {
            border: 1px solid #000000 !important;
            padding: 0.75rem !important;
            border-radius: 0.5rem !important;
            max-width: 100% !important;
            margin: 0 !important;
            color: #000000 !important;
            --bs-border-color: #000000 !important;
        }
        .invoice-card .text-muted,
        .invoice-card .text-dark,
        .invoice-card td,
        .invoice-card th,
        .invoice-card .report-summary-box,
        .invoice-card .report-footer {
            color: #000000 !important;
        }
        .row {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .invoice-header-bg {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%) !important;
            background-color: #0f172a !important;
            color: #ffffff !important;
            padding: 0.65rem 0.9rem !important;
            margin-bottom: 0.55rem !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .invoice-header-bg h3 { font-size: 1.05rem !important; color: #ffffff !important; }
        .invoice-header-bg h4 { font-size: 0.95rem !important; color: #ffffff !important; }
        .invoice-header-bg span { font-size: 9.5px !important; color: #ffffff !important; opacity: 1 !important; }
        .report-summary-row {
            margin-bottom: 0.5rem !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .report-summary-row > .col-12 {
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        .report-summary-box {
            padding: 0.4rem 0.5rem !important;
            font-size: 10px !important;
            border-color: #000000 !important;
        }
        .report-scope-box {
            padding: 0.35rem 0.5rem !important;
            margin-bottom: 0.45rem !important;
            font-size: 10px !important;
            border-color: #000000 !important;
            color: #000000 !important;
        }
        .report-summary-box .fs-5 {
            font-size: 13px !important;
        }
        .report-summary-box > .row {
            display: flex !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .report-summary-box > .row > .col,
        .report-summary-box > .row > [class*="col-"] {
            flex: 1 1 0% !important;
            width: auto !important;
            max-width: none !important;
            white-space: nowrap !important;
            padding-left: 0.25rem !important;
            padding-right: 0.25rem !important;
        }
        .report-summary-box .border-start,
        .report-summary-box .border-end {
            border-color: #000000 !important;
        }
        .project-overview-box {
            margin-bottom: 0.5rem !important;
            border-color: #000000 !important;
        }
        .project-overview-box > .row {
            display: flex !important;
            flex-wrap: nowrap !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .project-overview-box > .row > [class*="col-"] {
            flex: 1 1 0% !important;
            width: auto !important;
            max-width: none !important;
            padding: 0.35rem 0.5rem !important;
            overflow-wrap: break-word !important;
        }
        .project-overview-box .overview-label {
            font-size: 8.5px !important;
            margin-bottom: 0.1rem !important;
        }
        .project-overview-box .overview-value {
            font-size: 10px !important;
        }
        .project-overview-box .badge {
            font-size: 8px !important;
            padding: 0.18em 0.45em !important;
        }
        .report-table-heading { font-size: 10.5px !important; margin-bottom: 0.25rem !important; }
        .table-responsive { overflow: visible !important; }
        .report-table,
        .invoice-card .table-bordered {
            margin-bottom: 0.5rem !important;
            width: 100% !important;
            max-width: 100% !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
            empty-cells: show !important;
            border: 0 !important;
            --bs-table-border-color: #000000 !important;
        }
        .invoice-card .border,
        .invoice-card .border-top,
        .invoice-card .border-bottom,
        .invoice-card .border-start,
        .invoice-card .border-end,
        .invoice-card hr,
        .report-table,
        .report-table thead,
        .report-table tbody,
        .report-table tfoot,
        .report-table tr,
        .report-table th,
        .report-table td,
        .report-table .table-light,
        .invoice-card .table-bordered,
        .invoice-card .table-bordered thead,
        .invoice-card .table-bordered tbody,
        .invoice-card .table-bordered tfoot,
        .invoice-card .table-bordered tr,
        .invoice-card .table-bordered th,
        .invoice-card .table-bordered td,
        .invoice-card .table-bordered .table-light {
            border-color: #000000 !important;
        }
        .report-table thead,
        .report-table tbody,
        .report-table tfoot,
        .report-table tr,
        .invoice-card .table-bordered thead,
        .invoice-card .table-bordered tbody,
        .invoice-card .table-bordered tfoot,
        .invoice-card .table-bordered tr {
            border: 0 !important;
        }
        .report-table th,
        .invoice-card .table-bordered th {
            border-top: 1px solid #000000 !important;
            border-bottom: 1px solid #000000 !important;
            border-right: 1px solid #000000 !important;
            border-left: 0 !important;
            box-shadow: none !important;
            white-space: normal !important;
            overflow-wrap: break-word !important;
        }
        .report-table td,
        .invoice-card .table-bordered td {
            border-top: 0 !important;
            border-bottom: 1px solid #000000 !important;
            border-right: 1px solid #000000 !important;
            border-left: 0 !important;
            box-shadow: none !important;
            overflow-wrap: anywhere !important;
            word-break: break-word !important;
        }
        .report-table td.text-nowrap,
        .invoice-card .table-bordered td.text-nowrap {
            white-space: nowrap !important;
            overflow-wrap: normal !important;
            word-break: normal !important;
        }
        .report-table th:first-child,
        .report-table td:first-child,
        .invoice-card .table-bordered th:first-child,
        .invoice-card .table-bordered td:first-child {
            border-left: 1px solid #000000 !important;
        }
        .report-table:not(:has(thead)) tbody tr:first-child td,
        .invoice-card .table-bordered:not(:has(thead)) tbody tr:first-child td {
            border-top: 1px solid #000000 !important;
        }
        .report-table thead.table-light th,
        .report-table tfoot.table-light td,
        .invoice-card .table-bordered thead.table-light th,
        .invoice-card .table-bordered tfoot.table-light td,
        .invoice-card .table-bordered tr.table-light td {
            background-color: #f8f9fa !important;
        }
        .report-table td, .report-table th,
        .invoice-card .table-bordered td, .invoice-card .table-bordered th {
            padding: 0.16rem 0.24rem !important;
            font-size: 9px !important;
            line-height: 1.15 !important;
        }
        .report-table .badge,
        .invoice-card .table-bordered .badge {
            font-size: 8px !important;
            padding: 0.15em 0.4em !important;
        }
        tr {
            page-break-inside: avoid !important;
        }
        thead {
            display: table-header-group;
        }
        .report-footer {
            margin-top: 0.5rem !important;
            padding-top: 0.35rem !important;
            font-size: 9.5px !important;
            border-color: #000000 !important;
            page-break-inside: avoid !important;
        }
        .bg-light, .badge, .table-light {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>
