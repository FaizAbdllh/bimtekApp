body,
table,
td,
p {
    font-family: Arial, Helvetica, sans-serif;
}

body {
    margin: 0;
    padding: 0;
    background-color: #f1f5f9;
    color: #334155;
    font-size: 14px;
    line-height: 1.65;
    -webkit-text-size-adjust: 100%;
    -ms-text-size-adjust: 100%;
}

table {
    border-collapse: collapse;
}

.email-wrapper {
    width: 100%;
    background-color: #f1f5f9;
}

.email-card {
    width: 100%;
    max-width: 640px;
    background-color: #ffffff;
    border: 1px solid #dbe3ec;
    border-radius: 12px;
    overflow: hidden;
}

.email-header {
    background-color: #143d78;
    color: #ffffff;
    text-align: center;
}

.brand-kicker {
    margin: 0;
    color: #dbeafe;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
    line-height: 1.4;
    text-transform: uppercase;
}

.email-title {
    margin: 8px 0 4px;
    color: #ffffff;
    font-size: 22px;
    font-weight: 700;
    line-height: 1.3;
}

.email-subtitle {
    margin: 0;
    color: #dbeafe;
    font-size: 12px;
    line-height: 1.5;
}

.email-content {
    padding: 30px 32px;
}

.salutation,
.paragraph {
    margin: 0 0 16px;
    color: #334155;
    font-size: 14px;
    line-height: 1.65;
}

.section-title {
    margin: 0 0 8px;
    color: #0f2f5f;
    font-size: 17px;
    font-weight: 700;
    line-height: 1.4;
}

.small-title {
    margin: 0 0 8px;
    color: #334155;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: .3px;
    line-height: 1.45;
    text-transform: uppercase;
}

.info-box {
    margin: 18px 0;
    padding: 18px 20px;
    background-color: #f8fafc;
    border: 1px solid #dbe3ec;
    border-left: 4px solid #2563eb;
    border-radius: 8px;
}

.info-table {
    width: 100%;
}

.info-table td {
    padding: 4px 0;
    vertical-align: top;
    color: #334155;
    font-size: 13px;
    line-height: 1.55;
}

.info-label {
    width: 126px;
    padding-right: 12px !important;
    color: #64748b !important;
    font-weight: 700;
}

.info-value {
    color: #0f172a !important;
    font-weight: 600;
}

.notice {
    margin: 18px 0;
    padding: 15px 18px;
    border-radius: 8px;
    border: 1px solid #dbe3ec;
    font-size: 13px;
    line-height: 1.6;
}

.notice strong {
    display: block;
    margin-bottom: 3px;
}

.notice-success {
    color: #166534;
    background-color: #f0fdf4;
    border-color: #bbf7d0;
}

.notice-warning {
    color: #92400e;
    background-color: #fffbeb;
    border-color: #fde68a;
}

.notice-danger {
    color: #991b1b;
    background-color: #fef2f2;
    border-color: #fecaca;
}

.status-badge {
    display: inline-block;
    margin: 0 0 16px;
    padding: 6px 12px;
    color: #ffffff;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .4px;
    line-height: 1.4;
    text-transform: uppercase;
}

.status-success {
    background-color: #15803d;
}

.status-danger {
    background-color: #b91c1c;
}

.button-wrap {
    margin: 24px 0;
    text-align: center;
}

.email-button {
    display: inline-block;
    padding: 12px 26px;
    background-color: #1d4ed8;
    border: 1px solid #1d4ed8;
    border-radius: 8px;
    color: #ffffff !important;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.2;
    text-decoration: none;
}

.email-button-danger {
    background-color: #b91c1c;
    border-color: #b91c1c;
}

.credential-table {
    width: 100%;
    margin-top: 4px;
}

.credential-table td {
    padding: 7px 0;
    vertical-align: middle;
    font-size: 13px;
}

.credential-label {
    width: 125px;
    color: #64748b;
    font-weight: 700;
}

.credential-value {
    display: inline-block;
    padding: 5px 9px;
    background-color: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    color: #0f172a;
    font-family: Consolas, "Courier New", monospace;
    font-size: 13px;
    font-weight: 700;
    word-break: break-all;
}

.step-list {
    margin: 8px 0 0;
    padding: 0 0 0 20px;
    color: #334155;
}

.step-list li {
    margin: 0 0 8px;
    padding-left: 3px;
}

.step-list li:last-child {
    margin-bottom: 0;
}

.muted {
    color: #64748b !important;
}

.email-footer {
    padding: 22px 28px;
    background-color: #f8fafc;
    border-top: 1px solid #dbe3ec;
    color: #64748b;
    text-align: center;
}

.email-footer p {
    margin: 3px 0;
    font-size: 11px;
    line-height: 1.5;
}

.footer-title {
    color: #334155;
    font-size: 12px !important;
    font-weight: 700;
}

.footer-note {
    margin-top: 12px !important;
    color: #94a3b8;
    font-style: italic;
}

@media only screen and (max-width: 620px) {
    .email-content {
        padding: 24px 20px !important;
    }

    .email-title {
        font-size: 20px !important;
    }

    .info-label,
    .credential-label {
        width: 100px !important;
    }
}
