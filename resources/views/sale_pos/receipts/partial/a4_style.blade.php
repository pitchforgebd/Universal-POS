<style>
    .inv { font-family: 'BkTaka', 'Figtree', 'Nirmala UI', 'Kalpurush', 'SolaimanLipi', 'Noto Sans Bengali', sans-serif; color: #000; font-size: 13px; line-height: 1.5; font-variant-numeric: tabular-nums; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .inv * { font-family: inherit; }
    .inv table { width: 100%; border-collapse: collapse; background: none; }
    .inv td, .inv th { padding: 0; vertical-align: top; text-align: left; }
    .inv p { margin: 0; }
    .inv b, .inv strong { font-weight: 600; }
    .inv small { display: block; font-size: 11px; line-height: 1.4; font-weight: 400; color: #444 !important; }
    .inv small p { margin: 0; }
    .inv .n { text-align: right; }
    .inv .i-label { font-size: 12px; font-weight: 600; }

    .inv .i-letterhead { width: 100%; margin-bottom: 12px; }
    .inv .i-headertext { margin-bottom: 10px; }
    .inv .i-logo { width: 1%; padding-right: 16px; }
    .inv .i-logo img { max-height: 84px; max-width: 180px !important; width: auto; }
    .inv .i-shop { font-size: 24px; font-weight: 600; line-height: 1.25; margin-bottom: 2px; }
    .inv .i-seller { overflow-wrap: anywhere; }
    .inv .i-title { width: 1%; min-width: 180px; padding-left: 24px; text-align: right; white-space: nowrap; font-size: 28px; font-weight: 600; line-height: 1.15; }

    .inv .i-info { margin: 16px 0 18px; border-top: 2px solid #000; }
    .inv .i-info > tbody > tr > td { width: 50%; padding-top: 10px; overflow-wrap: anywhere; }
    .inv .i-info > tbody > tr > td.i-meta { padding-left: 40px; }
    .inv .i-meta td { padding: 1px 0; }
    .inv .i-meta td:first-child { width: 42%; padding-right: 12px; color: #444 !important; }
    .inv .i-meta td:last-child { text-align: right; }

    .inv .i-items thead { display: table-header-group; }
    .inv .i-items tr { page-break-inside: avoid; break-inside: avoid; }
    .inv .i-items th { padding: 7px 8px; font-weight: 600; line-height: 1.3; vertical-align: bottom; border-top: 1px solid #000; border-bottom: 1px solid #000; }
    .inv .i-items th small { display: inline; }
    .inv .i-items td { padding: 7px 8px; border-bottom: 1px solid #ccc; }
    .inv .i-items tbody tr:last-child td { border-bottom: 1px solid #000; }
    .inv .i-items .n { text-align: right; }
    .inv .i-items td.n { white-space: nowrap; }
    .inv .i-items td.n small { white-space: normal; }
    .inv .i-items .i-sl { width: 30px; }
    .inv .i-items .i-name { overflow-wrap: anywhere; }
    .inv .i-items td.i-name img { float: left; width: 44px; margin-right: 10px; }
    .inv .i-items .i-running td { padding: 0 0 6px; border: 0; text-align: right; font-size: 11px; }
    .inv .i-items .i-modifier .i-name { padding-left: 20px; }
    .inv .i-items .i-sum td { font-weight: 600; }

    .inv .i-close > tbody > tr, .inv .i-sign, .inv .i-foot { page-break-inside: avoid; break-inside: avoid; }
    .inv .i-sign, .inv .i-foot { page-break-before: avoid; break-before: avoid; }
    .inv .i-close { margin-top: 10px; }
    .inv .i-left { width: 54%; padding-right: 40px !important; }
    .inv .i-left > * + * { margin-top: 12px; }
    .inv .i-words::first-letter { text-transform: uppercase; }
    .inv .i-taxes { width: 260px; }
    .inv .i-taxes td { padding: 2px 0; }
    .inv .i-totals td { padding: 2px 8px; }
    .inv .i-totals td.n { white-space: nowrap; padding-left: 16px; }
    .inv .i-totals small { display: inline; }
    .inv .i-totals .i-grand td { padding: 8px; font-size: 18px; font-weight: 600; line-height: 1.3; border-top: 2px solid #000; border-bottom: 2px solid #000; }
    .inv .i-totals .i-grand + tr td { padding-top: 8px; }
    .inv .i-totals .i-strong td { font-weight: 600; }

    .inv .i-sign { margin-top: 52px; }
    .inv .i-sign td { width: 30%; text-align: center; }
    .inv .i-sign td:nth-child(2) { width: 40%; }
    .inv .i-sign span { display: block; padding-top: 5px; border-top: 1px solid #000; font-size: 12px; }
    .inv .i-foot { margin-top: 12px; }
    .inv .i-codes { display: flex; align-items: center; gap: 20px; }
    .inv .i-codes img { display: block; width: auto; max-width: none !important; margin: 0; }

    /* elegant: one blue, on the title, the item heading and the total */
    .inv-accent .i-title, .inv-accent .i-shop { color: #1e3a8a !important; }
    .inv-accent .i-info { border-top-color: #1e3a8a; }
    .inv-accent .i-items th { background: #1e3a8a !important; color: #fff !important; border-color: #1e3a8a; }
    .inv-accent .i-items th small { color: #fff !important; }
    .inv-accent .i-totals .i-grand td { background: #1e3a8a !important; color: #fff !important; border-color: #1e3a8a; }

    /* detailed and columnize: ruled boxes, for many number columns */
    .inv-grid .i-items th, .inv-grid .i-items td { border: 1px solid #777; }
    .inv-grid .i-items .i-running td { border: 0; }
    .inv-grid .i-items th, .inv-grid .i-items .i-sum td { background: #eee !important; }
    .inv-dense .i-items { font-size: 12px; }
    .inv-dense .i-items th, .inv-dense .i-items td { padding: 5px 6px; }
    .inv-dense .i-items small { font-size: 10px; }
    .inv-dense .i-items .i-name { min-width: 120px; }

    @media screen and (max-width: 640px) {
        .inv { overflow-x: auto; }
        .inv .i-title { white-space: normal; min-width: 0; font-size: 22px; }
        .inv .i-info > tbody > tr > td.i-meta { padding-left: 16px; }
        .inv .i-left { width: 40%; padding-right: 12px !important; }
    }
</style>
