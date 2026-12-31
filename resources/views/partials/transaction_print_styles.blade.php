<style>
    body {
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        padding: 1.75rem;
        background: #fff;
        color: #000000;
    }
    .invoice-card,
    .challan-card {
        max-width: 920px;
        margin: 0 auto;
        border: 1px solid #000000;
        padding: 1.5rem;
        border-radius: 0.75rem;
        color: #000000;
        --bs-border-color: #000000;
    }
    .invoice-card .border,
    .invoice-card .border-top,
    .invoice-card .border-bottom,
    .invoice-card .border-start,
    .invoice-card .border-end,
    .invoice-card hr,
    .challan-card .border,
    .challan-card .border-top,
    .challan-card .border-bottom,
    .challan-card .border-start,
    .challan-card .border-end,
    .challan-card hr,
    .tx-summary-box,
    .tx-notes,
    .tx-signatures,
    .tx-footer {
        border-color: #000000 !important;
    }
    .tx-table {
        --bs-table-border-color: #000000 !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
        empty-cells: show !important;
        border: 0 !important;
    }
    .tx-table,
    .tx-table thead,
    .tx-table tbody,
    .tx-table tfoot,
    .tx-table tr,
    .tx-table th,
    .tx-table td,
    .tx-table .table-light {
        border-color: #000000 !important;
    }
    .tx-table thead,
    .tx-table tbody,
    .tx-table tfoot,
    .tx-table tr {
        border: 0 !important;
    }
    .tx-table th {
        border-top: 1px solid #000000 !important;
        border-bottom: 1px solid #000000 !important;
        border-right: 1px solid #000000 !important;
        border-left: 0 !important;
        box-shadow: none !important;
    }
    .tx-table td {
        border-top: 0 !important;
        border-bottom: 1px solid #000000 !important;
        border-right: 1px solid #000000 !important;
        border-left: 0 !important;
        box-shadow: none !important;
    }
    .tx-table th:first-child,
    .tx-table td:first-child {
        border-left: 1px solid #000000 !important;
    }
    .tx-table:not(:has(thead)) tbody tr:first-child td {
        border-top: 1px solid #000000 !important;
    }
    .tx-table thead.table-light th,
    .tx-table tfoot.table-light td {
        background-color: #f8f9fa !important;
    }
    .invoice-card .text-muted,
    .invoice-card .text-dark,
    .invoice-card td,
    .invoice-card th,
    .invoice-card .tx-notes,
    .invoice-card .tx-footer,
    .challan-card .text-muted,
    .challan-card .text-dark,
    .challan-card td,
    .challan-card th,
    .challan-card .tx-notes,
    .challan-card .tx-signatures,
    .challan-card .tx-footer {
        color: #000000 !important;
    }
    .badge.bg-success,
    .badge.bg-danger {
        color: #ffffff !important;
    }
    .invoice-header-bg,
    .challan-header-bg {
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
    .invoice-header-bg span,
    .challan-header-bg h3,
    .challan-header-bg h4,
    .challan-header-bg span {
        color: #ffffff !important;
        opacity: 1 !important;
    }
    .tx-meta-row {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    .tx-meta-row > [class*="col-"]:first-child {
        padding-left: 0 !important;
        padding-right: 0.75rem !important;
        overflow-wrap: break-word;
    }
    .tx-meta-row > [class*="col-"]:last-child {
        padding-left: 0.75rem !important;
        padding-right: 0 !important;
        overflow-wrap: break-word;
    }
    .tx-meta-row .small,
    .tx-notes,
    .tx-notes .small {
        line-height: 1.4;
        overflow-wrap: break-word;
    }
    .row.justify-content-end {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    .row.justify-content-end > [class*="col-"] {
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    .tx-table td,
    .tx-table th {
        padding: 0.32rem 0.42rem;
        font-size: 11.5px;
        line-height: 1.2;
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
        body {
            padding: 0 !important;
            margin: 0 !important;
            background: #fff !important;
            color: #000000 !important;
            font-size: 10px !important;
        }
        .invoice-card,
        .challan-card {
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
        .invoice-card .tx-notes,
        .invoice-card .tx-footer,
        .challan-card .text-muted,
        .challan-card .text-dark,
        .challan-card td,
        .challan-card th,
        .challan-card .tx-notes,
        .challan-card .tx-signatures,
        .challan-card .tx-footer {
            color: #000000 !important;
        }
        .badge.bg-success,
        .badge.bg-danger {
            color: #ffffff !important;
        }
        .row {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .invoice-header-bg,
        .challan-header-bg {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%) !important;
            background-color: #0f172a !important;
            color: #ffffff !important;
            padding: 0.65rem 0.9rem !important;
            margin-bottom: 0.6rem !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .invoice-header-bg h3,
        .challan-header-bg h3 { font-size: 1.05rem !important; color: #ffffff !important; }
        .invoice-header-bg h4,
        .challan-header-bg h4 { font-size: 0.95rem !important; color: #ffffff !important; }
        .invoice-header-bg span,
        .challan-header-bg span { font-size: 9.5px !important; color: #ffffff !important; opacity: 1 !important; }

        .tx-meta-row {
            margin-left: 0 !important;
            margin-right: 0 !important;
            margin-bottom: 0.55rem !important;
        }
        .tx-meta-row > [class*="col-"]:first-child {
            padding-left: 0 !important;
            padding-right: 0.65rem !important;
            overflow-wrap: break-word !important;
        }
        .tx-meta-row > [class*="col-"]:last-child {
            padding-left: 0.65rem !important;
            padding-right: 0 !important;
            overflow-wrap: break-word !important;
        }
        .tx-meta-row h5 { font-size: 0.92rem !important; margin-top: 0.2rem !important; margin-bottom: 0.15rem !important; }
        .tx-meta-row .small { font-size: 9.5px !important; line-height: 1.3 !important; margin-bottom: 0.12rem !important; }
        .tx-meta-row .badge { font-size: 8px !important; padding: 0.15em 0.4em !important; }

        .tx-table-heading { font-size: 10.5px !important; margin-bottom: 0.25rem !important; }
        .tx-table {
            margin-bottom: 0.55rem !important;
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
        .challan-card .border,
        .challan-card .border-top,
        .challan-card .border-bottom,
        .challan-card .border-start,
        .challan-card .border-end,
        .challan-card hr,
        .tx-table,
        .tx-table thead,
        .tx-table tbody,
        .tx-table tfoot,
        .tx-table tr,
        .tx-table th,
        .tx-table td,
        .tx-table .table-light {
            border-color: #000000 !important;
        }
        .tx-table thead,
        .tx-table tbody,
        .tx-table tfoot,
        .tx-table tr {
            border: 0 !important;
        }
        .tx-table th {
            border-top: 1px solid #000000 !important;
            border-bottom: 1px solid #000000 !important;
            border-right: 1px solid #000000 !important;
            border-left: 0 !important;
            box-shadow: none !important;
            white-space: normal !important;
            overflow-wrap: break-word !important;
        }
        .tx-table td {
            border-top: 0 !important;
            border-bottom: 1px solid #000000 !important;
            border-right: 1px solid #000000 !important;
            border-left: 0 !important;
            box-shadow: none !important;
            overflow-wrap: anywhere !important;
        }
        .tx-table td.text-nowrap {
            white-space: nowrap !important;
            overflow-wrap: normal !important;
        }
        .tx-table th:first-child,
        .tx-table td:first-child {
            border-left: 1px solid #000000 !important;
        }
        .tx-table:not(:has(thead)) tbody tr:first-child td {
            border-top: 1px solid #000000 !important;
        }
        .tx-table thead.table-light th,
        .tx-table tfoot.table-light td {
            background-color: #f8f9fa !important;
        }
        .tx-table td,
        .tx-table th {
            padding: 0.18rem 0.28rem !important;
            font-size: 9.5px !important;
            line-height: 1.15 !important;
        }
        tr {
            page-break-inside: avoid !important;
        }
        thead {
            display: table-header-group;
        }
        .tx-summary-box {
            padding: 0.45rem 0.65rem !important;
            font-size: 9.5px !important;
            border-color: #000000 !important;
            page-break-inside: avoid !important;
        }
        .tx-summary-box .fs-5 {
            font-size: 11px !important;
        }
        .tx-summary-box hr {
            margin: 0.25rem 0 !important;
        }
        .tx-notes {
            margin-top: 0.5rem !important;
            padding: 0.4rem 0.65rem !important;
            font-size: 9.5px !important;
            line-height: 1.35 !important;
            border-color: #000000 !important;
            overflow-wrap: break-word !important;
            page-break-inside: avoid !important;
        }
        .tx-signatures {
            margin-top: 1.25rem !important;
            padding-top: 0.5rem !important;
            font-size: 9.5px !important;
            border-color: #000000 !important;
            page-break-inside: avoid !important;
        }
        .tx-footer {
            margin-top: 0.6rem !important;
            padding-top: 0.35rem !important;
            font-size: 9.5px !important;
            border-color: #000000 !important;
            page-break-inside: avoid !important;
        }
        .row.justify-content-end {
            margin-left: 0 !important;
            margin-right: 0 !important;
            page-break-inside: avoid !important;
        }
        .row.justify-content-end > [class*="col-"] {
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        .bg-light, .badge, .table-light {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>
